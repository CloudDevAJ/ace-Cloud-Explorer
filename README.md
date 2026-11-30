
# ACE Cloud Explorer

ACE Cloud Explorer is an AWS-hosted web application designed to help users explore cloud services, their categories, and practical use cases.

The project demonstrates AWS infrastructure deployment, public and private networking, secure resource access, and dynamic application integration with Amazon S3.

## Project Overview

The application is hosted on an Amazon EC2 instance inside a custom Virtual Private Cloud (VPC). Cloud service information is stored in a private Amazon S3 bucket and retrieved dynamically using the AWS CLI.

The infrastructure also includes a private EC2 instance that is accessible through the public instance acting as a bastion host.

The project was developed to gain practical experience with AWS infrastructure, networking, application deployment, and cloud security.

## Key Features

### Application
- Dynamic cloud service information retrieved from Amazon S3.
- Search by service name, category, description, or use case.
- Automatically generated category filters.
- Responsive web interface.
- S3 connection status and error handling.
- Configurable AWS region and S3 bucket.

### Infrastructure
- Custom AWS VPC with public and private subnets.
- Public EC2 instance hosting the web application.
- Private EC2 instance isolated from direct internet access.
- Bastion host for controlled SSH access.
- Private S3 bucket for application data.
- IAM instance profile for accessing S3 without hard-coded AWS credentials.
- Security groups for controlling network traffic.

## Technologies Used

| Technology | Purpose |
|---|---|
| AWS VPC | Virtual network infrastructure |
| Amazon EC2 | Virtual servers and application hosting |
| Amazon S3 | Application data storage |
| AWS IAM | Access management and permissions |
| AWS CLI | Retrieving application data from S3 |
| Linux | Server operating environment |
| Apache | Web server |
| PHP | Server-side application logic |
| HTML/CSS | Web interface and styling |
| JavaScript | Search and category filtering |
| JSON | Structured cloud service data |
| Git and GitHub | Version control and documentation |

## Architecture

The infrastructure is deployed inside a custom AWS VPC containing a public subnet and a private subnet.

The public EC2 instance hosts the Apache web server and PHP application. It also acts as a bastion host for administrative access to the private EC2 instance.

Application data is stored separately in a private Amazon S3 bucket. The public EC2 instance retrieves this data using an IAM instance profile.

### Architecture Diagram

![ACE Cloud Explorer Architecture](architecture/architecture.png)

### Infrastructure Components

| Component | Purpose |
|---|---|
| VPC | Provides an isolated virtual network |
| Public Subnet | Hosts the publicly accessible EC2 instance |
| Private Subnet | Hosts the isolated EC2 instance |
| Internet Gateway | Enables internet connectivity for public resources |
| Route Tables | Control network traffic routing |
| Security Groups | Control permitted inbound and outbound traffic |
| Public EC2 | Hosts the application and acts as a bastion host |
| Private EC2 | Demonstrates private infrastructure deployment |
| S3 Bucket | Stores cloud service information |
| IAM Instance Profile | Provides temporary AWS credentials to EC2 |

## How It Works

### Application Workflow

1. The user accesses the web application through the public EC2 instance.
2. Apache receives the HTTP request and executes the PHP application.
3. PHP uses the AWS CLI to retrieve `services.json` from Amazon S3.
4. The EC2 instance authenticates using credentials provided through its IAM instance profile.
5. PHP processes the JSON data and generates the service cards and category filters.
6. JavaScript allows users to search and filter the displayed services.

Updating the JSON file in S3 allows the application content to change without modifying the PHP source code.

### Private Instance Access

The private EC2 instance does not have a public IP address.

Administrative access is performed through the public EC2 instance acting as a bastion host.

```text
Administrator
      |
      | SSH
      v
Public EC2 / Bastion Host
      |
      | SSH over private network
      v
Private EC2 Instance
```

This demonstrates how internal infrastructure can be isolated from direct internet access while remaining accessible for authorized administration.

## Project Screenshots

### Web Application

The application displays AWS cloud services, descriptions, categories, and practical use cases retrieved from Amazon S3.

![ACE Cloud Explorer Web Application](Screenshots/ace-home-page.jpg)

### Amazon S3 Data Source

Cloud service information is stored in a private S3 bucket and retrieved dynamically by the application.

![Amazon S3 Data](Screenshots/s3-services-data.jpg)

### Private EC2 Access

The private EC2 instance is accessed through the public EC2 instance acting as a bastion host.

![Private EC2 Access](Screenshots/private-ec2-access.jpg)

## Setup and Deployment

The infrastructure was deployed manually using AWS to understand how individual cloud services are configured and connected.

### Prerequisites

- Access to an AWS account or AWS learning environment.
- Permission to create VPC, EC2, and S3 resources.
- An IAM instance profile with appropriate S3 read permissions.
- SSH access to the EC2 instances.
- Apache, PHP, and AWS CLI installed on the public EC2 instance.

### Infrastructure Deployment

1. Create a custom VPC.
2. Create public and private subnets.
3. Create and attach an Internet Gateway.
4. Configure the public and private route tables.
5. Configure security groups for the EC2 instances.
6. Launch an EC2 instance in the public subnet.
7. Launch an EC2 instance in the private subnet without a public IP address.
8. Create a private S3 bucket.
9. Upload `services.json` to the S3 bucket.
10. Attach an IAM instance profile with S3 read permissions to the public EC2 instance.

### Application Deployment

1. Connect to the public EC2 instance using SSH.
2. Install Apache, PHP, and the AWS CLI.
3. Copy `index.php` to the Apache document root.
4. Configure the S3 bucket name and AWS region if required.
5. Start the Apache web server.
6. Access the application using the public EC2 address.
7. Verify that service information is retrieved from S3.
8. Verify SSH access to the private instance through the bastion host.

## Application Configuration

The application supports environment variables to make deployment reusable across different AWS environments.

| Environment Variable | Default Value | Purpose |
|---|---|---|
| `ACE_S3_BUCKET` | `ace-cloud-explorer-2026` | S3 bucket containing application data |
| `AWS_REGION` | `us-east-1` | AWS region |

The default S3 object is `services.json`.

When deploying the application using a different bucket or region, configure these environment variables in the web server environment.

No AWS access keys are required in the application source code when an appropriate EC2 IAM instance profile is available.

## Security Design

The project demonstrates several infrastructure and application security practices:

- Private subnet isolation.
- Controlled administrative access through a bastion host.
- Security groups restricting network traffic.
- Private S3 bucket access.
- IAM-based authentication using temporary AWS credentials.
- No hard-coded AWS access keys.
- HTML output escaping using `htmlspecialchars()`.
- Shell argument escaping using `escapeshellarg()`.
- Application error handling when S3 data is unavailable.

Sensitive files such as SSH private keys and environment configuration files are excluded from version control through `.gitignore`.

## Challenges and Troubleshooting

### Accessing the Private EC2 Instance

The private instance could not be accessed directly from the internet because it did not have a public IP address.

This was addressed by using the public EC2 instance as a bastion host and connecting to the private instance through its private IP address.

### Accessing S3 Without Hard-Coded Credentials

The PHP application required permission to retrieve `services.json` from a private S3 bucket.

An IAM instance profile was attached to the EC2 instance, allowing the application to access S3 without storing AWS access keys in the source code.

### Separating Application Logic and Data

Instead of storing cloud service information directly inside the PHP code, the information was stored in a JSON file in Amazon S3.

This allows application content to be updated independently of the source code.

### Application Error Handling

The application displays an error message when valid service data cannot be retrieved from S3.

JavaScript event handling also checks whether the search input exists, preventing unnecessary browser errors when the application cannot load its data.

## Repository Structure

```text
ace-cloud-explorer/
├── app/
│   ├── index.php
│   ├── services.json
│   └── README.md
├── architecture/
│   └── architecture.png
├── Screenshots/
│   ├── ace-home-page.jpg
│   ├── s3-services-data.jpg
│   └── private-ec2-access.jpg
├── .gitignore
└── README.md
```

## What I Learned

This project helped me understand how multiple AWS services work together to support a cloud-hosted application.

I gained practical experience in:

- Designing AWS virtual networks.
- Configuring public and private subnets.
- Understanding Internet Gateways and route tables.
- Deploying and managing Linux EC2 instances.
- Configuring security groups.
- Accessing private infrastructure through a bastion host.
- Integrating applications with Amazon S3.
- Using IAM roles instead of hard-coded credentials.
- Deploying a PHP application using Apache.
- Troubleshooting cloud infrastructure and application connectivity.
- Documenting infrastructure using architecture diagrams and GitHub.

One of the most important lessons was understanding how networking, routing, IAM permissions, and security groups work together to control access to cloud resources.

## Project Limitations

The project was developed in an AWS learning environment to demonstrate cloud infrastructure and security fundamentals.

The current implementation:

- Uses manually configured infrastructure.
- Combines the web server and bastion host on one EC2 instance.
- Does not provide high availability.
- Does not include an automated deployment pipeline.
- Does not include centralized application monitoring.

The original application was demonstrated in the AWS learning environment. Live deployment testing of the latest code improvements remains pending.

## Future Improvements

- Rebuild the infrastructure using Terraform or AWS CloudFormation.
- Automate application deployment using GitHub Actions.
- Implement Amazon CloudWatch monitoring and logging.
- Separate the web server and bastion host.
- Refine IAM permissions using least-privilege principles.
- Replace AWS CLI calls with the AWS SDK for PHP.
- Explore load balancing and Auto Scaling.
- Add controlled outbound internet access for private resources if required.

## Project Background

This project originated as a Cloud Infrastructure course project at Sheridan College as part of the Bachelor of Computer Science program specializing in Cloud Computing.

It has been refined and documented as a portfolio project to demonstrate practical cloud infrastructure, networking, application deployment, and security skills.
