<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <title>Follow-Up Ticket</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #fff;
        }

        .header {
            text-align: center;
            padding: 20px;
            background-color: #f8f9fa;
            border-bottom: 3px solid #0000FF;
            margin-bottom: 30px;
        }

        .header img {
            height: 60px;
            margin-bottom: 10px;
        }

        .header h1 {
            color: #0000FF;
            font-size: 24px;
            margin: 10px 0;
        }

        .header p {
            color: #666;
            font-size: 12px;
            margin: 5px 0;
        }

        .section {
            margin-bottom: 25px;
        }

        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #0000FF;
            margin-bottom: 10px;
            padding-bottom: 5px;
            border-bottom: 2px solid #dee2e6;
        }

        .info-table {
            width: 100%;
            margin-bottom: 15px;
        }

        .info-table td {
            padding: 8px 5px;
            vertical-align: top;
        }

        .info-table td:first-child {
            font-weight: bold;
            width: 180px;
            color: #495057;
        }

        .details-box {
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 4px;
            border-left: 4px solid #0000FF;
            margin-bottom: 20px;
        }

        .acknowledge-section {
            background-color: #e7f3ff;
            border: 1px solid #007bff;
            border-radius: 4px;
            padding: 20px;
            margin: 30px 0;
            text-align: center;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            margin: 10px 5px;
            border-radius: 5px;
            color: #fff !important;
            text-decoration: none;
            font-weight: bold;
            text-align: center;
        }

        .btn-acknowledge {
            background-color: #28a745;
        }

        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 2px solid #dee2e6;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
    </style>
</head>

<body>
    <div class="header">
        <img src="https://eo-unified-ims.com/images/logo.png" alt="EmpireOne BPO Solutions Inc.">
        <h1>FOLLOW-UP TICKET</h1>
        <p><strong>EMPIREONE BPO SOLUTIONS INC.</strong></p>
        <p>IT Department</p>
    </div>
    <div class="container">
        <p>Hi <strong>{{ $ticket['requestor'] }}</strong>,</p>
        <p>
            <strong>{{ $ticket['created_by'] }}</strong> of the IT Department created a follow-up ticket on your behalf.
            Please review the details below and acknowledge it.
        </p>

        <div class="section">
            <div class="section-title">Ticket Details</div>
            <table class="info-table">
                <tr>
                    <td>Ticket No.:</td>
                    <td><strong>{{ $ticket['ticket_id'] }}</strong></td>
                </tr>
                <tr>
                    <td>Requestor Name:</td>
                    <td><strong>{{ $ticket['requestor'] }}</strong></td>
                </tr>
                <tr>
                    <td>Department:</td>
                    <td>{{ $ticket['department'] ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Category:</td>
                    <td>{{ $ticket['category'] ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Site:</td>
                    <td>{{ $ticket['site'] ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Station / Room:</td>
                    <td>{{ $ticket['station'] ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Urgent Type:</td>
                    <td>{{ $ticket['isUrgent'] ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>Schedule:</td>
                    <td>{{ $ticket['start'] }} - {{ $ticket['end'] }}</td>
                </tr>
                <tr>
                    <td>Created By:</td>
                    <td><strong>{{ $ticket['created_by'] }}</strong></td>
                </tr>
            </table>
        </div>

        <div class="section">
            <div class="section-title">Details Request</div>
            <div class="details-box">{!! nl2br(e($ticket['details'])) !!}</div>
        </div>

        <div class="section">
            <div class="section-title">Follow-Up Reason</div>
            <div class="details-box">{!! nl2br(e($ticket['follow_up_reason'])) !!}</div>
        </div>

        <div class="acknowledge-section">
            <p><strong>Click the button below to confirm that you acknowledge this ticket.</strong></p>
            <a href="{{ $ticket['acknowledgeUrl'] }}" class="btn btn-acknowledge">I Acknowledge</a>
            <p style="font-size: 12px; color: #666;">
                Once acknowledged, the ticket will be marked as Closed.
            </p>
        </div>

        <div class="footer">
            <p><strong>EMPIREONE BPO SOLUTIONS INC.</strong></p>
            <p>This is an automated message from the IT Department.</p>
            <p>Please do not reply directly to this email.</p>
            <p>&copy; {{ date('Y') }} EmpireOne BPO Solutions Inc. All rights reserved.</p>
        </div>
    </div>
</body>

</html>
