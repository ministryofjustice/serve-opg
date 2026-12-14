module "ssm_ec2_instance_data_access" {
  source           = "./modules/ssm_ec2_instance"
  instance_type    = "t3.micro"
  subnet_id        = module.network.application_subnets[0].id
  name             = "data-access"
  tags             = local.default_tags
  instance_profile = data.aws_iam_instance_profile.data_access.name
  vpc_id           = module.network.vpc.id
}

data "aws_iam_instance_profile" "data_access" {
  name = "data-access"
}

data "aws_iam_role" "data_access" {
  name = "data-access"
}

# Attach AmazonSSMManagedInstanceCore to role
resource "aws_iam_role_policy_attachment" "ssm_core_policy_document" {
  role       = data.aws_iam_role.data_access.name
  policy_arn = "arn:aws:iam::aws:policy/AmazonSSMManagedInstanceCore"
}

data "aws_iam_policy_document" "data_access_database_password" {
  statement {
    sid    = "ReadDatabasePassword"
    effect = "Allow"

    actions = [
      "secretsmanager:DescribeSecret",
      "secretsmanager:GetSecretValue",
    ]

    resources = [
      aws_secretsmanager_secret.database_password.arn,
    ]
  }
}

resource "aws_iam_policy" "data_access_database_password" {
  count = local.environment == "production" ? 0 : 1

  name   = "data-access-database-password"
  policy = data.aws_iam_policy_document.data_access_database_password.json
}

resource "aws_iam_role_policy_attachment" "data_access_database_password" {
  count = local.environment == "production" ? 0 : 1

  role       = data.aws_iam_role.data_access.name
  policy_arn = aws_iam_policy.data_access_database_password[0].arn
}
