
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Follow-Up Ticket</title>

    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f3f5f9;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #334155;
        }

        .email-wrapper {
            width: 100%;
            padding: 35px 15px;
            background-color: #f3f5f9;
        }

        .container {
            max-width: 720px;
            margin: 0 auto;
            background-color: #ffffff;
            border: 1px solid #e5eaf1;
            border-radius: 10px;
            overflow: hidden;
        }

        .header {
            padding: 30px 25px;
            text-align: center;
            background-color: #ffffff;
            border-bottom: 4px solid #1646a0;
        }

        .header img {
            max-width: 190px;
            max-height: 65px;
            object-fit: contain;
            margin-bottom: 15px;
        }

        .header h1 {
            margin: 5px 0;
            font-size: 23px;
            font-weight: 700;
            letter-spacing: 1px;
            color: #1646a0;
        }

        .header p {
            margin: 3px 0;
            font-size: 12px;
            color: #64748b;
        }

        .content {
            padding: 30px;
        }

        .greeting {
            margin-bottom: 22px;
        }

        .greeting p {
            margin: 0 0 12px;
        }

        .greeting strong {
            color: #1646a0;
        }

        .section {
            margin-top: 28px;
        }

        .section-title {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 15px;
            font-weight: 700;
            color: #1646a0;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table tr {
            border-bottom: 1px solid #f1f5f9;
        }

        .info-table td {
            padding: 11px 10px;
            vertical-align: top;
        }

        .info-table td:first-child {
            width: 175px;
            font-weight: 600;
            color: #64748b;
        }

        .info-table td:last-child {
            color: #1e293b;
        }

        .ticket-number {
            font-weight: 700;
            color: #1646a0 !important;
        }

        .details-box {
            padding: 18px;
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #1646a0;
            border-radius: 5px;
            color: #475569;
            white-space: normal;
            overflow-wrap: break-word;
        }

        .acknowledge-section {
            margin-top: 32px;
            padding: 25px 20px;
            text-align: center;
            background-color: #f0f6ff;
            border: 1px solid #d6e5ff;
            border-radius: 8px;
        }

        .acknowledge-section h3 {
            margin: 0 0 8px;
            color: #1646a0;
            font-size: 17px;
        }

        .acknowledge-section p {
            margin: 5px 0 15px;
            color: #475569;
        }

        .btn {
            display: inline-block;
            padding: 13px 35px;
            background-color: #1646a0;
            border-radius: 5px;
            color: #ffffff !important;
            text-decoration: none;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        .btn:hover {
            background-color: #10377e;
        }

        .acknowledge-note {
            margin-top: 15px !important;
            margin-bottom: 0 !important;
            font-size: 12px;
            color: #64748b !important;
        }

        .footer {
            padding: 25px 20px;
            text-align: center;
            background-color: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .footer strong {
            color: #1646a0;
            font-size: 13px;
            letter-spacing: 0.5px;
        }

        .footer p {
            margin: 5px 0;
            font-size: 11px;
            color: #94a3b8;
        }

        @media only screen and (max-width: 600px) {
            .email-wrapper {
                padding: 10px;
            }

            .content {
                padding: 20px 15px;
            }

            .header {
                padding: 25px 15px;
            }

            .info-table td {
                padding: 9px 5px;
            }

            .info-table td:first-child {
                width: 125px;
            }

            .header h1 {
                font-size: 20px;
            }

            .btn {
                display: block;
                padding: 13px 15px;
            }
        }
    </style>
</head>

<body>

    <div class="email-wrapper">
        <div class="container">

            <!-- Header -->
            <div class="header">
                <img
                    src="https://s3.amazonaws.com/empireone-ticketing-system/unified/2026/oIGuJtHsWmuAK8diGALpYZwS1ECXFUcjnDiGVYYQ.png"
                    alt="EmpireOne BPO Solutions Inc."
                >

                <h1>FOLLOW-UP TICKET</h1>
                <p><strong>EMPIREONECX</strong></p>
                <p>Information Technology Department</p>
            </div>

            <!-- Main Content -->
            <div class="content">

                <div class="greeting">
                    <p>Dear <strong>{{ $ticket['requestor'] }}</strong>,</p>

                    <p>
                        This is to inform you that
                        <strong>{{ $ticket['created_by'] }}</strong>
                        from the Information Technology Department has
                        created a follow-up ticket on your behalf.
                    </p>

                    <p>
                        Please review the ticket information below and
                        acknowledge receipt and confirmation of the request
                        by clicking the acknowledgment button.
                    </p>
                </div>

                <!-- Ticket Information -->
                <div class="section">
                    <div class="section-title">
                        TICKET INFORMATION
                    </div>

                    <table class="info-table">
                        <tr>
                            <td>Ticket Number</td>
                            <td class="ticket-number">
                                {{ $ticket['ticket_id'] }}
                            </td>
                        </tr>

                        <tr>
                            <td>Requestor</td>
                            <td>
                                <strong>{{ $ticket['requestor'] }}</strong>
                            </td>
                        </tr>

                        <tr>
                            <td>Department</td>
                            <td>{{ $ticket['department'] ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <td>Category</td>
                            <td>{{ $ticket['category'] ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <td>Site</td>
                            <td>{{ $ticket['site'] ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <td>Station / Room</td>
                            <td>{{ $ticket['station'] ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <td>Urgency Level</td>
                            <td>{{ $ticket['isUrgent'] ?? 'N/A' }}</td>
                        </tr>

                        <tr>
                            <td>Schedule</td>
                            <td>
                                {{ $ticket['start'] }} - {{ $ticket['end'] }}
                            </td>
                        </tr>

                        <tr>
                            <td>Created By</td>
                            <td>
                                <strong>{{ $ticket['created_by'] }}</strong>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Request Details -->
                <div class="section">
                    <div class="section-title">
                        REQUEST DETAILS
                    </div>

                    <div class="details-box">
                        {!! nl2br(e($ticket['details'])) !!}
                    </div>
                </div>

                <!-- Follow-Up Reason -->
                <div class="section">
                    <div class="section-title">
                        REASON FOR FOLLOW-UP
                    </div>

                    <div class="details-box">
                        {!! nl2br(e($ticket['follow_up_reason'])) !!}
                    </div>
                </div>

                <!-- Acknowledgment -->
                <div class="acknowledge-section">
                    <h3>Action Required: Acknowledgment</h3>

                    <p>
                        Kindly confirm that you have reviewed and
                        acknowledged the follow-up ticket.
                    </p>

                    <a
                        href="{{ $ticket['acknowledgeUrl'] }}"
                        class="btn"
                    >
                        ACKNOWLEDGE TICKET
                    </a>

                    <p class="acknowledge-note">
                        Please note: Acknowledging this ticket will
                        automatically mark it as Closed in the system.
                    </p>
                </div>

            </div>

            <!-- Footer -->
            <div class="footer">
                <strong>EMPIREONECX</strong>

                <p>Information Technology Department</p>

                <p>
                    This is an automated notification.
                    Please do not reply directly to this email.
                </p>

                <p>
                    &copy; {{ date('Y') }} EmpireOneCX.
                    All Rights Reserved.
                </p>
            </div>

        </div>
    </div>

</body>
</html>
