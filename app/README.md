
# ACE Application

ACE Cloud Explorer uses PHP to display information about AWS cloud services.

## Data Source

Cloud service information is stored in a JSON file named `services.json` in Amazon S3.

Keeping application data separate from the source code allows service information to be updated without modifying the main PHP application.

## AWS Access

The EC2 instance uses an IAM instance profile to access Amazon S3 without storing AWS access keys directly in the application.

## Security

The S3 bucket remains private, and access is controlled through IAM permissions.
