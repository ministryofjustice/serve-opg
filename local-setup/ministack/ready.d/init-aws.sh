#!/bin/sh
# Creates the AWS resources serve-opg needs once MiniStack is ready.
# MiniStack runs this with sh and sets AWS_DEFAULT_REGION from MINISTACK_REGION.
# awslocal is used because the bundled AWS CLI v1 does not honour AWS_ENDPOINT_URL for every service (e.g. SQS).
set -eu

account_id="000000000000"
script_dir="${MINISTACK_INIT_SCRIPT_DIR:-$(dirname "$0")}"

create_bucket() {
    awslocal s3api create-bucket \
        --bucket "$1" \
        --create-bucket-configuration "LocationConstraint=${AWS_DEFAULT_REGION}"
    awslocal s3api put-bucket-policy \
        --bucket "$1" \
        --policy "{ \"Statement\": [ { \"Sid\": \"DenyUnEncryptedObjectUploads\", \"Effect\": \"Deny\", \"Principal\": { \"AWS\": \"*\" }, \"Action\": \"s3:PutObject\", \"Resource\": \"arn:aws:s3:::$1/*\", \"Condition\": { \"StringNotEquals\": { \"s3:x-amz-server-side-encryption\": \"AES256\" } } }, { \"Sid\": \"DenyInsecureTransport\", \"Effect\": \"Deny\", \"Principal\": { \"AWS\": \"*\" }, \"Action\": \"s3:PutObject\", \"Resource\": \"arn:aws:s3:::$1/*\", \"Condition\": { \"Bool\": { \"aws:SecureTransport\": false } } } ] }"
}

create_bucket "test-bucket"

bucket="sirius-test-bucket"
create_bucket "$bucket"
key_id=$(awslocal kms create-key \
    --description "sirius key" \
    --key-usage ENCRYPT_DECRYPT \
    --origin AWS_KMS \
    --query KeyMetadata.KeyId \
    --output text)
awslocal kms create-alias --alias-name alias/sirius-s3 --target-key-id "$key_id"
awslocal s3api put-bucket-encryption \
    --bucket "$bucket" \
    --server-side-encryption-configuration "{\"Rules\":[{\"ApplyServerSideEncryptionByDefault\":{\"SSEAlgorithm\":\"aws:kms\",\"KMSMasterKeyID\":\"$key_id\"},\"BucketKeyEnabled\":true}]}"
awslocal s3api get-bucket-encryption --bucket "$bucket"

awslocal dynamodb create-table --cli-input-json "file://${script_dir}/attempts_table.json"
awslocal dynamodb create-table --cli-input-json "file://${script_dir}/sessions_table.json"

awslocal secretsmanager create-secret --name "database-password" --secret-string "dcdb2018!"

# Create EventBridge buses
awslocal events create-event-bus --name serve-bus
awslocal events create-event-bus --name sirius-bus

# Create forwarding rule on serve-bus
awslocal events put-rule \
    --name forward-to-sirius \
    --event-bus-name serve-bus \
    --event-pattern '{"source": ["opg.supervision.serve"]}'

# Event bus targets require a role that EventBridge can assume
events_role_arn=$(awslocal iam create-role \
    --role-name serve-events-forwarder \
    --assume-role-policy-document '{"Version":"2012-10-17","Statement":[{"Effect":"Allow","Principal":{"Service":"events.amazonaws.com"},"Action":"sts:AssumeRole"}]}' \
    --query Role.Arn \
    --output text)

# Add target: sirius-bus
awslocal events put-targets \
    --event-bus-name serve-bus \
    --rule forward-to-sirius \
    --targets "[{\"Id\":\"sirius-bus-target\",\"Arn\":\"arn:aws:events:${AWS_DEFAULT_REGION}:${account_id}:event-bus/sirius-bus\",\"RoleArn\":\"${events_role_arn}\"}]"

# The queue doesn't actually exist on sirius side but we can't pull directly from eventbus so we add it to test our setup works
queue_url=$(awslocal sqs create-queue --queue-name sirius-queue --query QueueUrl --output text)

awslocal sqs get-queue-attributes \
    --queue-url "$queue_url" \
    --attribute-names QueueArn

# Create rule on sirius-bus
awslocal events put-rule \
    --name sirius-receiver \
    --event-bus-name sirius-bus \
    --event-pattern '{"source": ["opg.supervision.serve"]}'

# Add target: SQS queue
awslocal events put-targets \
    --event-bus-name sirius-bus \
    --rule sirius-receiver \
    --targets "[{\"Id\":\"sirius-queue-target\",\"Arn\":\"arn:aws:sqs:${AWS_DEFAULT_REGION}:${account_id}:sirius-queue\"}]"
