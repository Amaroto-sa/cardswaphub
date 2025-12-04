<?php
/**
 * Email Templates - Modern Professional Design
 */

/**
 * Get base email template wrapper
 */
function getEmailTemplate($content, $title = '') {
    return '
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>' . htmlspecialchars($title) . '</title>
</head>
<body style="margin: 0; padding: 0; font-family: \'Inter\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); background-color: #f1f5f9;">
    <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 60px 20px;">
        <tr>
            <td align="center">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0" width="600" style="max-width: 600px; background-color: #ffffff; border-radius: 16px; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); overflow: hidden;">
                    <!-- Header with gradient -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); padding: 50px 40px; text-align: center; position: relative;">
                            <div style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: url(\'data:image/svg+xml,%3Csvg width=\'60\' height=\'60\' viewBox=\'0 0 60 60\' xmlns=\'http://www.w3.org/2000/svg\'%3E%3Cg fill=\'none\' fill-rule=\'evenodd\'%3E%3Cg fill=\'%23ffffff\' fill-opacity=\'0.05\'%3E%3Cpath d=\'M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z\'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E\') repeat;"></div>
                            <h1 style="margin: 0; color: #ffffff; font-size: 32px; font-weight: 900; letter-spacing: -1px; position: relative; z-index: 1; text-shadow: 0 2px 10px rgba(0,0,0,0.2);">CardSwapHub</h1>
                            <p style="margin: 8px 0 0; color: rgba(255,255,255,0.9); font-size: 14px; font-weight: 500; position: relative; z-index: 1;">Your Trusted Gift Card Exchange Platform</p>
                        </td>
                    </tr>
                    
                    <!-- Content -->
                    <tr>
                        <td style="padding: 50px 40px; background-color: #ffffff;">
                            ' . $content . '
                        </td>
                    </tr>
                    
                    <!-- Footer -->
                    <tr>
                        <td style="background: linear-gradient(to bottom, #f8fafc 0%, #f1f5f9 100%); padding: 40px; text-align: center; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0 0 8px; color: #64748b; font-size: 13px; line-height: 1.6; font-weight: 500;">
                                © ' . date('Y') . ' CardSwapHub. All rights reserved.
                            </p>
                            <p style="margin: 0 0 16px; color: #94a3b8; font-size: 12px; line-height: 1.6;">
                                This email was sent to you because you have an account with CardSwapHub.
                            </p>
                            <div style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                                <p style="margin: 0; color: #94a3b8; font-size: 11px; line-height: 1.6;">
                                    Need help? Contact us at <a href="mailto:support@cardswaphub.com" style="color: #7c3aed; text-decoration: none;">support@cardswaphub.com</a>
                                </p>
                            </div>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>';
}

/**
 * Email Verification Template
 */
function getEmailVerificationTemplate($firstName, $verificationLink) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 4H4C2.9 4 2 4.9 2 6V18C2 19.1 2.9 20 4 20H20C21.1 20 22 19.1 22 18V6C22 4.9 21.1 4 20 4Z" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M22 6L12 13L2 6" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Welcome to CardSwapHub!</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #7c3aed;">' . htmlspecialchars($firstName) . '</strong>, we\'re excited to have you on board!</p>
    </div>
    
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; padding: 32px; margin: 40px 0; text-align: center; border: 2px solid #e2e8f0;">
        <p style="margin: 0 0 24px; color: #334155; font-size: 16px; line-height: 1.7; font-weight: 500;">
            Please verify your email address to complete your registration and start using CardSwapHub.
        </p>
        <a href="' . htmlspecialchars($verificationLink) . '" 
           style="display: inline-block; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(124, 58, 237, 0.4); transition: all 0.3s ease;">
            Verify Email Address
        </a>
    </div>
    
    <div style="margin-top: 40px; padding-top: 32px; border-top: 2px solid #e2e8f0;">
        <p style="margin: 0 0 12px; color: #64748b; font-size: 14px; line-height: 1.6; font-weight: 600;">
            Link not working?
        </p>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
            <p style="margin: 0; word-break: break-all; color: #7c3aed; font-size: 12px; line-height: 1.6; font-family: monospace;">
                ' . htmlspecialchars($verificationLink) . '
            </p>
        </div>
        <p style="margin: 0; color: #94a3b8; font-size: 12px; line-height: 1.6;">
            This verification link will expire in 24 hours.
        </p>
    </div>';
    
    return getEmailTemplate($content, 'Verify Your Email - CardSwapHub');
}

/**
 * Password Reset Template
 */
function getPasswordResetTemplate($resetLink) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M15 7H18C18.5304 7 19.0391 7.21071 19.4142 7.58579C19.7893 7.96086 20 8.46957 20 9V19C20 19.5304 19.7893 20.0391 19.4142 20.4142C19.0391 20.7893 18.5304 21 18 21H6C5.46957 21 4.96086 20.7893 4.58579 20.4142C4.21071 20.0391 4 19.5304 4 19V9C4 8.46957 4.21071 7.96086 4.58579 7.58579C4.96086 7.21071 5.46957 7 6 7H9" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M9 7V5C9 4.20435 9.31607 3.44129 9.87868 2.87868C10.4413 2.31607 11.2044 2 12 2C12.7956 2 13.5587 2.31607 14.1213 2.87868C14.6839 3.44129 15 4.20435 15 5V7" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Reset Your Password</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">We received a request to reset your password</p>
    </div>
    
    <div style="background: linear-gradient(135deg, #fef3c7 0%, #fee2e2 100%); border-radius: 12px; padding: 32px; margin: 40px 0; text-align: center; border: 2px solid #fde68a;">
        <p style="margin: 0 0 24px; color: #92400e; font-size: 16px; line-height: 1.7; font-weight: 500;">
            Click the button below to reset your password. If you didn\'t request this, you can safely ignore this email.
        </p>
        <a href="' . htmlspecialchars($resetLink) . '" 
           style="display: inline-block; background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(245, 158, 11, 0.4);">
            Reset Password
        </a>
    </div>
    
    <div style="margin-top: 40px; padding-top: 32px; border-top: 2px solid #e2e8f0;">
        <p style="margin: 0 0 12px; color: #64748b; font-size: 14px; line-height: 1.6; font-weight: 600;">
            Link not working?
        </p>
        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
            <p style="margin: 0; word-break: break-all; color: #f59e0b; font-size: 12px; line-height: 1.6; font-family: monospace;">
                ' . htmlspecialchars($resetLink) . '
            </p>
        </div>
        <p style="margin: 0; color: #94a3b8; font-size: 12px; line-height: 1.6;">
            This reset link will expire in 1 hour for security reasons.
        </p>
    </div>';
    
    return getEmailTemplate($content, 'Reset Your Password - CardSwapHub');
}

/**
 * Gift Card Submitted Template (Pending)
 */
function getGiftCardSubmittedTemplate($firstName, $amount, $cardType, $transactionId) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2L2 7L12 12L22 7L12 2Z" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M2 17L12 22L22 17" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M2 12L12 17L22 12" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Gift Card Submitted!</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #7c3aed;">' . htmlspecialchars($firstName) . '</strong>, your gift card has been received</p>
    </div>
    
    <div style="background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); border-radius: 16px; padding: 40px; margin: 40px 0; text-align: center; color: #ffffff; box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);">
        <p style="margin: 0 0 12px; font-size: 13px; opacity: 0.95; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;">Estimated Amount</p>
        <p style="margin: 0 0 16px; font-size: 42px; font-weight: 900; letter-spacing: -1px; text-shadow: 0 2px 10px rgba(0,0,0,0.2);">' . htmlspecialchars($amount) . '</p>
        <div style="background: rgba(255,255,255,0.15); border-radius: 8px; padding: 12px; display: inline-block;">
            <p style="margin: 0; font-size: 14px; opacity: 0.95; font-weight: 600;">' . htmlspecialchars($cardType) . ' Gift Card</p>
        </div>
    </div>
    
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; padding: 28px; margin: 32px 0; border: 2px solid #e2e8f0;">
        <p style="margin: 0 0 12px; color: #334155; font-size: 14px; line-height: 1.6; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">Transaction ID</p>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
            <p style="margin: 0; color: #7c3aed; font-size: 16px; line-height: 1.6; font-family: monospace; font-weight: 600;">
                #' . htmlspecialchars($transactionId) . '
            </p>
        </div>
        <p style="margin: 0; color: #64748b; font-size: 15px; line-height: 1.7; font-weight: 500;">
            Your gift card is now under review. We\'ll notify you once it\'s been processed. This usually takes 24-48 hours.
        </p>
    </div>
    
    <div style="background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%); border-left: 4px solid #7c3aed; border-radius: 12px; padding: 24px; margin: 32px 0;">
        <p style="margin: 0 0 12px; color: #1e40af; font-size: 16px; line-height: 1.6; font-weight: 700;">What happens next?</p>
        <p style="margin: 0; color: #1e40af; font-size: 15px; line-height: 1.7; font-weight: 500;">
            Our team will verify your gift card and process the redemption. You\'ll receive an email notification once the review is complete.
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="' . APP_URL . '/transactions.php" 
           style="display: inline-block; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(124, 58, 237, 0.4);">
            View Transaction
        </a>
    </div>';
    
    return getEmailTemplate($content, 'Gift Card Submitted - CardSwapHub');
}

/**
 * Gift Card Approved Template
 */
function getGiftCardApprovedTemplate($firstName, $amount, $cardType, $transactionId = null) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M20 6L9 17L4 12" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Gift Card Approved!</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #10b981;">' . htmlspecialchars($firstName) . '</strong>, great news!</p>
    </div>
    
    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 16px; padding: 40px; margin: 40px 0; text-align: center; color: #ffffff; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);">
        <p style="margin: 0 0 12px; font-size: 13px; opacity: 0.95; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;">Your Gift Card Has Been Approved</p>
        <p style="margin: 0 0 16px; font-size: 42px; font-weight: 900; letter-spacing: -1px; text-shadow: 0 2px 10px rgba(0,0,0,0.2);">' . htmlspecialchars($amount) . '</p>
        <div style="background: rgba(255,255,255,0.15); border-radius: 8px; padding: 12px; display: inline-block;">
            <p style="margin: 0; font-size: 14px; opacity: 0.95; font-weight: 600;">' . htmlspecialchars($cardType) . ' Gift Card</p>
        </div>
    </div>
    
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; padding: 28px; margin: 32px 0; border: 2px solid #e2e8f0;">';
    
    if ($transactionId) {
        $content .= '<p style="margin: 0 0 12px; color: #334155; font-size: 14px; line-height: 1.6; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">Transaction ID</p>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
            <p style="margin: 0; color: #10b981; font-size: 16px; line-height: 1.6; font-family: monospace; font-weight: 600;">
                #' . htmlspecialchars($transactionId) . '
            </p>
        </div>';
    }
    
    $content .= '<p style="margin: 0 0 12px; color: #334155; font-size: 16px; line-height: 1.6; font-weight: 700;">What happens next?</p>
        <p style="margin: 0; color: #64748b; font-size: 15px; line-height: 1.7; font-weight: 500;">
            The funds have been added to your CardSwapHub account balance. You can now request a withdrawal or use the funds for future transactions.
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="' . APP_URL . '/transactions.php" 
           style="display: inline-block; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);">
            View Transaction
        </a>
    </div>';
    
    return getEmailTemplate($content, 'Gift Card Approved - CardSwapHub');
}

/**
 * Gift Card Rejected Template
 */
function getGiftCardRejectedTemplate($firstName, $reason = '') {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #f59e0b 0%, #ef4444 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(245, 158, 11, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M18 6L6 18M6 6L18 18" stroke="white" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Gift Card Submission Update</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #f59e0b;">' . htmlspecialchars($firstName) . '</strong></p>
    </div>
    
    <div style="background: linear-gradient(135deg, #fef3c7 0%, #fee2e2 100%); border-left: 4px solid #f59e0b; border-radius: 12px; padding: 28px; margin: 32px 0;">
        <p style="margin: 0 0 16px; color: #92400e; font-size: 16px; line-height: 1.7; font-weight: 700;">Unfortunately, your gift card submission could not be approved.</p>';
    
    if (!empty($reason)) {
        $content .= '<div style="background: rgba(255,255,255,0.6); border-radius: 8px; padding: 16px; margin-top: 12px;">
            <p style="margin: 0 0 8px; color: #92400e; font-size: 14px; line-height: 1.6; font-weight: 600;">Reason:</p>
            <p style="margin: 0; color: #92400e; font-size: 15px; line-height: 1.7; font-weight: 500;">' . htmlspecialchars($reason) . '</p>
        </div>';
    }
    
    $content .= '</div>
    
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; padding: 28px; margin: 32px 0; border: 2px solid #e2e8f0;">
        <p style="margin: 0 0 12px; color: #334155; font-size: 16px; line-height: 1.6; font-weight: 700;">What can you do?</p>
        <p style="margin: 0; color: #64748b; font-size: 15px; line-height: 1.7; font-weight: 500;">
            You can submit a new gift card or contact our support team if you have any questions about this decision.
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="' . APP_URL . '/submit-giftcard.php" 
           style="display: inline-block; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(124, 58, 237, 0.4);">
            Submit New Card
        </a>
    </div>';
    
    return getEmailTemplate($content, 'Gift Card Update - CardSwapHub');
}

/**
 * Withdrawal Approved Template
 */
function getWithdrawalApprovedTemplate($firstName, $amount, $method) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2V22M17 5L12 10L7 5" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Withdrawal Approved!</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #10b981;">' . htmlspecialchars($firstName) . '</strong>, your withdrawal has been processed</p>
    </div>
    
    <div style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 16px; padding: 40px; margin: 40px 0; text-align: center; color: #ffffff; box-shadow: 0 10px 30px rgba(16, 185, 129, 0.3);">
        <p style="margin: 0 0 12px; font-size: 13px; opacity: 0.95; text-transform: uppercase; letter-spacing: 2px; font-weight: 600;">Withdrawal Amount</p>
        <p style="margin: 0 0 16px; font-size: 42px; font-weight: 900; letter-spacing: -1px; text-shadow: 0 2px 10px rgba(0,0,0,0.2);">' . htmlspecialchars($amount) . '</p>
        <div style="background: rgba(255,255,255,0.15); border-radius: 8px; padding: 12px; display: inline-block;">
            <p style="margin: 0; font-size: 14px; opacity: 0.95; font-weight: 600;">Via ' . htmlspecialchars(ucfirst($method)) . '</p>
        </div>
    </div>
    
    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 12px; padding: 28px; margin: 32px 0; border: 2px solid #e2e8f0;">
        <p style="margin: 0 0 12px; color: #334155; font-size: 16px; line-height: 1.6; font-weight: 700;">Processing Time</p>
        <p style="margin: 0; color: #64748b; font-size: 15px; line-height: 1.7; font-weight: 500;">
            Your funds should arrive within 1-3 business days, depending on your payment method. You\'ll receive a confirmation once the transfer is complete.
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="' . APP_URL . '/dashboard.php" 
           style="display: inline-block; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(16, 185, 129, 0.4);">
            View Transaction
        </a>
    </div>';
    
    return getEmailTemplate($content, 'Withdrawal Approved - CardSwapHub');
}

/**
 * Password Changed Template
 */
function getPasswordChangedTemplate($firstName) {
    $content = '
    <div style="text-align: center; margin-bottom: 40px;">
        <div style="width: 100px; height: 100px; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); border-radius: 50%; margin: 0 auto 24px; display: inline-flex; align-items: center; justify-content: center; box-shadow: 0 10px 30px rgba(124, 58, 237, 0.3);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M12 8V12M12 16H12.01" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
        </div>
        <h2 style="margin: 0 0 12px; color: #0f172a; font-size: 28px; font-weight: 800; letter-spacing: -0.5px;">Password Changed Successfully</h2>
        <p style="margin: 0; color: #64748b; font-size: 16px; line-height: 1.6; font-weight: 500;">Hi <strong style="color: #7c3aed;">' . htmlspecialchars($firstName) . '</strong></p>
    </div>
    
    <div style="background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%); border-left: 4px solid #7c3aed; border-radius: 12px; padding: 28px; margin: 32px 0;">
        <p style="margin: 0 0 16px; color: #1e40af; font-size: 16px; line-height: 1.7; font-weight: 700;">Your password has been successfully changed.</p>
        <p style="margin: 0; color: #1e40af; font-size: 15px; line-height: 1.7; font-weight: 500;">
            If you didn\'t make this change, please contact our support team immediately to secure your account.
        </p>
    </div>
    
    <div style="text-align: center; margin-top: 40px;">
        <a href="' . APP_URL . '/dashboard.php" 
           style="display: inline-block; background: linear-gradient(135deg, #7c3aed 0%, #ec4899 100%); color: #ffffff; text-decoration: none; padding: 16px 40px; border-radius: 10px; font-weight: 700; font-size: 16px; letter-spacing: 0.3px; box-shadow: 0 8px 20px rgba(124, 58, 237, 0.4);">
            Go to Dashboard
        </a>
    </div>';
    
    return getEmailTemplate($content, 'Password Changed - CardSwapHub');
}

