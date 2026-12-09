#!/bin/bash

# Configure msmtp with environment variables at runtime
if [ -n "$GMAIL_ADDRESS" ] && [ -n "$GMAIL_APP_PASSWORD" ] && [ -n "$GMAIL_FROM_EMAIL" ]; then
    cat > /etc/msmtprc <<EOF
account default
host smtp.gmail.com
port 587
tls on
tls_starttls on
auth on
user $GMAIL_ADDRESS
password $GMAIL_APP_PASSWORD
from $GMAIL_FROM_EMAIL
EOF
    chmod 600 /etc/msmtprc
    echo "msmtp configured for $GMAIL_ADDRESS"
else
    echo "Warning: Gmail SMTP environment variables not set"
fi

# Start Apache
exec apache2-foreground
