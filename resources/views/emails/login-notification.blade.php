<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Login Detected</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            background-color: #f4f4f4;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 600px;
            margin: 20px auto;
            background-color: #ffffff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }
        .header {
            padding: 30px 20px;
            text-align: center;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
        }
        .content {
            padding: 30px 20px;
        }
        .greeting {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 20px;
        }
        .alert-box {
            background-color: #f8fafc;
            border-left: 4px solid #2563eb;
            padding: 15px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .alert-box strong {
            display: block;
            margin-bottom: 10px;
            color: #1e40af;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        .info-table th,
        .info-table td {
            padding: 10px 15px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        .info-table th {
            background-color: #f8fafc;
            font-weight: 600;
            width: 40%;
        }
        .footer {
            background-color: #f8fafc;
            padding: 20px;
            text-align: center;
            font-size: 14px;
            color: #6b7280;
        }
        .footer a {
            color: #2563eb;
            text-decoration: none;
        }
        .button {
            display: inline-block;
            background-color: #2563eb;
            color: #ffffff;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🔐 New Login Detected</h1>
        </div>
        
        <div class="content">
            <p class="greeting">Hello {{ $userName }},</p>
            
            <p>We detected a new login to your account. If this was you, you can safely ignore this email. If you didn't authorize this login, please secure your account immediately.</p>
            
            <div class="alert-box">
                <strong>Login Details</strong>
                <table class="info-table">
                    <tr>
                        <th>Time</th>
                        <td>{{ $loginTime }}</td>
                    </tr>
                    <tr>
                        <th>Device</th>
                        <td>{{ $deviceInfo['device'] ?? 'Unknown' }}</td>
                    </tr>
                    <tr>
                        <th>Platform</th>
                        <td>{{ $deviceInfo['platform'] ?? 'Unknown' }}</td>
                    </tr>
                    <tr>
                        <th>IP Address</th>
                        <td>{{ $deviceInfo['ip'] ?? 'Unknown' }}</td>
                    </tr>
                    <tr>
                        <th>Browser</th>
                        <td>{{ $deviceInfo['user_agent'] ?? 'Unknown' }}</td>
                    </tr>
                </table>
            </div>
            
            <p>If you don't recognize this activity, we recommend:</p>
            <ul>
                <li>Changing your password immediately</li>
                <li>Enabling two-factor authentication</li>
                <li>Reviewing your account activity</li>
            </ul>
            
            <p style="text-align: center;">
                <a href="{{ config('app.url') }}" class="button">Review Account</a>
            </p>
        </div>
        
        <div class="footer">
            <p>This is an automated security notification from {{ config('app.name') }}.</p>
            <p>If you have questions, please contact our <a href="mailto:{{ config('mail.support_address') }}">support team</a>.</p>
        </div>
    </div>
</body>
</html>
