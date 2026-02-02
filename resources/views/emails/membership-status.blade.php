<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Membership Status Update</title>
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
        .status-box {
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .status-box.approved {
            background-color: #ecfdf5;
            border-left: 4px solid #059669;
        }
        .status-box.rejected {
            background-color: #fef2f2;
            border-left: 4px solid #dc2626;
        }
        .status-box strong {
            display: block;
            margin-bottom: 10px;
            font-size: 18px;
        }
        .status-box.approved strong {
            color: #047857;
        }
        .status-box.rejected strong {
            color: #b91c1c;
        }
        .status-badge {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 4px;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 14px;
            margin-bottom: 10px;
        }
        .status-badge.approved {
            background-color: #059669;
            color: #ffffff;
        }
        .status-badge.rejected {
            background-color: #dc2626;
            color: #ffffff;
        }
        .message-text {
            color: #4b5563;
            margin: 15px 0;
        }
        .org-name {
            font-weight: 600;
            color: #1e293b;
        }
        .footer {
            padding: 20px;
            text-align: center;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }
        .footer p {
            margin: 5px 0;
            color: #64748b;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Membership Status Update</h1>
        </div>
        <div class="content">
            <p class="greeting">Hi {{ $userName }},</p>
            
            @if($status === 'approved')
                <div class="status-box approved">
                    <span class="status-badge approved">Approved</span>
                    <strong>Welcome to {{ $organizationName }}!</strong>
                    <p class="message-text">{{ $message }}</p>
                </div>
            @else
                <div class="status-box rejected">
                    <span class="status-badge rejected">Declined</span>
                    <strong>Membership Request Update</strong>
                    <p class="message-text">{{ $message }}</p>
                </div>
            @endif
            
            <p>If you have any questions about your membership status, please contact {{ $organizationName }} directly.</p>
        </div>
        <div class="footer">
            <p>{{ config('app.name') }}</p>
            <p>This is an automated message. Please do not reply directly to this email.</p>
        </div>
    </div>
</body>
</html>
