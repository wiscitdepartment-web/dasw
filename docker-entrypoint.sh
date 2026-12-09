#!/bin/bash

# Configure msmtp with environment variables at runtime
if [ -n "$GMAIL_ADDRESS" ] && [ -n "$GMAIL_APP_PASSWORD" ] && [ -n "$GMAIL_FROM_EMAIL" ]; then
    GMAIL_APP_PASSWORD="${GMAIL_APP_PASSWORD//[[:space:]]/}"
    cat > /etc/msmtprc <<EOF
account default
host smtp.gmail.com
port 587
timeout 10
tls on
tls_starttls on
auth on
user $GMAIL_ADDRESS
password $GMAIL_APP_PASSWORD
from $GMAIL_ADDRESS
EOF
    if ! chown www-data:www-data /etc/msmtprc || ! chmod 600 /etc/msmtprc; then
        echo "Error: could not set secure permissions on /etc/msmtprc"
        exit 1
    fi
    echo "msmtp configured for $GMAIL_ADDRESS"
else
    echo "Warning: Gmail SMTP environment variables not set"
fi

# Start Apache
exec apache2-foreground
