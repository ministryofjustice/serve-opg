# LocalStack 4.7 drops DynamoDB updates that rely on the default PUT action.
# The PHP SDK session writer relies on this behavior: https://github.com/aws/aws-sdk-php/issues/3182
FROM localstack/localstack:4.6@sha256:5a97e0f9917a3f0d9630bb13b9d8ccf10cbe52f33252807d3b4e21418cc21348 as localstack

COPY ./local-setup/localstack/localstack-init.sh /etc/localstack/init/ready.d/init-aws.sh
COPY ./local-setup/localstack/healthcheck.sh /tmp/healthcheck.sh
COPY ./local-setup/localstack/attempts_table.json /tmp/attempts_table.json
COPY ./local-setup/localstack/sessions_table.json /tmp/sessions_table.json
RUN chmod 544 /etc/localstack/init/ready.d/init-aws.sh && chmod 544 /tmp/healthcheck.sh
RUN apt-get -y install jq
