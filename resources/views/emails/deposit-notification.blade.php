<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deposit Alert</title>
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
        .success-box {
            background-color: #ecfdf5;
            border-left: 4px solid #059669;
            padding: 20px;
            margin: 20px 0;
            border-radius: 4px;
        }
        .success-box strong {
            display: block;
            margin-bottom: 10px;
            color: #047857;
            font-size: 18px;
        }
        .amount {
            font-size: 32px;
            font-weight: 700;
            color: #059669;
            margin: 15px 0;
        }
        .details {
            background-color: #f8fafc;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e2e8f0;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            color: #64748b;
        }
        .detail-value {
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
            <h1>Deposit Alert</h1>
        </div>
        <div class="content">
            <p class="greeting">Hi {{ $userName }},</p>
            
            <p>You ave successfully deposited <b>₦{{ number_format($amount, 2) }}</b> into your account. Here are the details:</p>
            
            <div class="success-box">
                <strong>Deposit Successful!</strong>
                <div class="amount">₦{{ number_format($amount, 2) }}</div>
            </div>
            
            <div class="details">
                <div class="detail-row">
                    <span class="detail-label">Account Number</span>
                    <span class="detail-value">{{ $accountNumber }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Transaction ID</span>
                    <span class="detail-value">{{ $transactionId }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">New Balance</span>
                    <span class="detail-value">₦{{ $newBalance }}</span>
                </div>
                <div class="detail-row">
                    <span class="detail-label">Time</span>
                    <span class="detail-value">{{ $depositTime }}</span>
                </div>
            </div>
            
            <p>If you didn't make this deposit, please contact our support team immediately.</p>
        </div>
        <div class="footer">
            <p>{{ config('app.name') }}</p>
            <p>This is an automated message. Please do not reply directly to this email.</p>
        </div>
    </div>
</body>
</html>
