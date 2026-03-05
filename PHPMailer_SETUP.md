# PHPMailer Configuration Guide

## Quick Setup

1. **Create `.env` file** in the project root (copy from `.env.example` if available)

2. **Configure SMTP settings** in `.env`:

```env
SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USER=your-email@gmail.com
SMTP_PASS=your-app-password
SMTP_FROM_EMAIL=your-email@gmail.com
SMTP_FROM_NAME=School Exit System
```

## Gmail Setup

1. Enable 2-Step Verification on your Google Account
2. Generate an App Password:
   - Go to: https://myaccount.google.com/apppasswords
   - Select "Mail" and "Other (Custom name)"
   - Enter "QRCODE_EXIT System"
   - Copy the 16-character password
   - Use this as `SMTP_PASS` in `.env`

## Other SMTP Providers

### Outlook/Hotmail
```env
SMTP_HOST=smtp-mail.outlook.com
SMTP_PORT=587
```

### Yahoo
```env
SMTP_HOST=smtp.mail.yahoo.com
SMTP_PORT=587
```

### Custom SMTP Server
```env
SMTP_HOST=mail.yourschool.edu
SMTP_PORT=587
SMTP_USER=exit-system@yourschool.edu
SMTP_PASS=your-password
```

## Testing

1. Access: `http://10.0.0.35/QRCODE_EXIT/test-email.php`
2. Check if email is sent successfully
3. Verify email arrives in inbox

## Troubleshooting

- **"SMTP connect() failed"**: Check firewall, port 587/465 is open
- **"Authentication failed"**: Verify SMTP_USER and SMTP_PASS are correct
- **"Could not instantiate mail function"**: Check PHPMailer is installed via Composer
- **Gmail "Less secure app" error**: Use App Password instead of regular password

## Security Notes

- Never commit `.env` file to version control
- Use App Passwords for Gmail (not your main password)
- Keep SMTP credentials secure

