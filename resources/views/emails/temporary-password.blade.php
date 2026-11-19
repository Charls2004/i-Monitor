<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Password Reset – Blue Theme</title>
    <style>
        /* Modern reset & base */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: #eef3fc;
            -webkit-font-smoothing: antialiased;
        }

        /* Responsive adjustments */
        @media only screen and (max-width: 600px) {
            .card-table {
                border-radius: 16px !important;
            }
            .card-padding {
                padding: 28px 20px !important;
            }
            .header-padding {
                padding: 20px 20px 0 20px !important;
            }
            .footer-padding {
                padding: 16px 20px 24px 20px !important;
            }
            .password-box {
                font-size: 20px !important;
                padding: 12px 16px !important;
                letter-spacing: 1px !important;
            }
            .btn-login {
                display: block !important;
                width: 100% !important;
                text-align: center !important;
                padding: 16px 20px !important;
                font-size: 16px !important;
            }
            .heading {
                font-size: 22px !important;
            }
            .main-title {
                font-size: 18px !important;
            }
            .footer-links {
                display: block !important;
                margin-top: 8px !important;
                text-align: center !important;
            }
            .brand-logo {
                font-size: 20px !important;
            }
        }

        /* Hover effect for button (progressive enhancement) */
        .btn-blue:hover {
            background: #1d4ed8 !important;
            box-shadow: 0 8px 28px rgba(37, 99, 235, 0.4) !important;
            transform: scale(1.02);
            transition: all 0.2s ease;
        }
        a.btn-blue {
            transition: all 0.2s ease;
        }
    </style>
</head>
<body style="margin:0; padding:0; background-color:#eef3fc; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;">

    <!-- MAIN WRAPPER -->
    <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: linear-gradient(145deg, #eef3fc 0%, #dce6f5 100%); padding: 40px 0;">
        <tr>
            <td align="center">

                <!-- CARD CONTAINER (max-width: 520px) -->
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px; margin:0 auto; background:#ffffff; border-radius:28px; box-shadow: 0 20px 60px rgba(30, 58, 138, 0.08), 0 4px 16px rgba(30, 58, 138, 0.04); overflow:hidden;" class="card-table">

                    <!-- ACCENT GRADIENT BAR (Blue tones) -->
                    <tr>
                        <td style="height:6px; background: linear-gradient(90deg, #2563eb, #3b82f6, #60a5fa); font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    <!-- HEADER -->
                    <tr>
                        <td style="padding: 28px 32px 0 32px; background:#ffffff;" class="header-padding">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="brand-logo">
                                        <table cellpadding="0" cellspacing="0" border="0">
                                            <tr>
                                                <td valign="middle">
                                                    <img src="{{ asset('images/logo.png') }}" alt="i-Monitor Logo" style="height:32px; width:auto; display:block; border:none; outline:none; text-decoration:none; margin-right:10px;" />
                                                </td>
                                                <td valign="middle" style="font-size:22px; font-weight:700; color:#1e3a8a; letter-spacing:-0.5px;">
                                                    i‑Monitor
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                    <td align="right">
                                        <span style="background: #dbeafe; color: #1d4ed8; font-size:12px; font-weight:600; padding:4px 14px; border-radius:100px; letter-spacing:0.3px; text-transform:uppercase;">Secure</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <!-- BODY -->
                    <tr>
                        <td style="padding: 28px 32px 32px 32px; background:#ffffff;" class="card-padding">

                            @if($context === 'new_account')
                                <!-- Title with hand wave icon -->
                                <h1 style="font-size:24px; font-weight:700; color:#1e3a8a; margin:0 0 10px 0; letter-spacing:-0.3px; display:flex; align-items:center; gap:10px;" class="heading">
                                    <span style="font-size:26px; line-height:1;">👋</span> Welcome to i-Monitor!
                                </h1>

                                <!-- Description -->
                                <p style="font-size:15px; line-height:1.6; color:#334155; margin:0 0 26px 0;">
                                    An account has been created for you. Use Your Email and the temporary password below to sign in.
                                </p>

                                @if($registeredEmail)
                                    <p style="font-size:14px; line-height:1.6; color:#334155; margin:0 0 18px 0;">
                                        <strong>Registered email:</strong> {{ $registeredEmail }}
                                    </p>
                                @endif
                            @else
                                <!-- Title with lock icon -->
                                <h1 style="font-size:24px; font-weight:700; color:#1e3a8a; margin:0 0 10px 0; letter-spacing:-0.3px; display:flex; align-items:center; gap:10px;" class="heading">
                                    <span style="font-size:26px; line-height:1;">🔐</span> Password Reset
                                </h1>

                                <!-- Description -->
                                <p style="font-size:15px; line-height:1.6; color:#334155; margin:0 0 26px 0;">
                                    We received a request to reset your password. Use the temporary password below to sign in.
                                </p>
                            @endif

                            <!-- PASSWORD CARD (Dark navy blue panel) -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background: #0f172a; border-radius:16px; margin:0 0 26px 0; border: 1px solid rgba(255,255,255,0.06);">
                                <tr>
                                    <td align="center" style="padding: 18px 16px 16px 16px;">
                                        <span style="font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.8px; color:#93c5fd; display:block; margin-bottom:6px;">Temporary password</span>
                                        <span style="font-size:28px; font-weight:600; font-family: 'Courier New', 'JetBrains Mono', monospace; letter-spacing:2px; color:#ffffff; background: rgba(255,255,255,0.05); padding:8px 24px; border-radius:12px; border:1px solid rgba(255,255,255,0.06); display:inline-block; word-break:break-all;" class="password-box">
                                            {{ $temporaryPassword }}
                                        </span>
                                    </td>
                                </tr>
                            </table>

                            <!-- INFO NOTE (Soft blue tint) -->
                            <table width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#eff6ff; border-radius:12px; border-left:4px solid #3b82f6; margin:0 0 30px 0;">
                                <tr>
                                    <td style="padding: 14px 18px;">
                                        <p style="font-size:14px; line-height:1.5; color:#1e3a8a; margin:0; display:flex; align-items:flex-start; gap:8px;">
                                            <span><strong>Note:</strong> This temporary password will expire {{ $context === 'new_account' ? 'in 24 hours' : 'in 10 minutes' }}. You will be required to change your password immediately after your first login.</span>
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <!-- ACTION BUTTON (Blue gradient pill) -->
                            <table cellpadding="0" cellspacing="0" border="0" style="margin:0 0 30px 0; width:100%;">
                                <tr>
                                    <td align="center" style="border-radius:100px; background: linear-gradient(135deg, #2563eb, #3b82f6); box-shadow: 0 8px 24px rgba(37, 99, 235, 0.3);">
                                        <a href="{{ url('/login') }}" style="display:inline-block; background: linear-gradient(135deg, #2563eb, #3b82f6); color:#ffffff; font-size:16px; font-weight:600; text-decoration:none; padding:16px 48px; border-radius:100px; letter-spacing:0.2px; border:1px solid rgba(255,255,255,0.15);" class="btn-login btn-blue">
                                            Log In to Your Account →
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <!-- Security footer text -->
                            <p style="font-size:14px; line-height:1.6; color:#4b5563; margin:0 0 4px 0; text-align:center;">
                                @if($context === 'new_account')
                                    If you did not expect this account, contact your i-Monitor administrator.
                                @else
                                    If you did not request this reset, contact your i-Monitor administrator immediately.
                                @endif
                            </p>

                        </td>
                    </tr>

                    <!-- DIVIDER LINE -->
                    <tr>
                        <td style="padding:0 32px; background:#ffffff;">
                            <hr style="border:0; height:1px; background:linear-gradient(90deg, transparent, #bfdbfe, transparent); margin:0;" />
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding: 18px 32px 24px 32px; background:#ffffff;" class="footer-padding">
                            <table width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td align="center" style="font-size:13px; color:#64748b; font-weight:500;">
                                        &copy; {{ date('Y') }} i-Monitor. All rights reserved.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                </table>
                <!-- END CARD -->

                <!-- BOTTOM NOTE (outside card) -->
                <table width="100%" cellpadding="0" cellspacing="0" border="0" style="max-width:520px; margin:18px auto 0 auto;">
                    <tr>
                        <td align="center" style="font-size:11px; color:#94a3b8; letter-spacing:0.2px; padding:0 20px;">
                            This is an automated security message. Please do not reply.
                        </td>
                    </tr>
                </table>

            </td>
        </tr>
    </table>

</body>
</html>
