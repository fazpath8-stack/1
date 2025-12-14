<?php
/**
 * Email sending function for password reset
 * This is a simplified version for demonstration
 * In production, use PHPMailer or similar library
 */

function sendPasswordResetEmail($email, $code, $lang = 'ar') {
    $subject = $lang === 'ar' ? 'إعادة تعيين كلمة المرور - CreativeSaudi' : 'Password Reset - CreativeSaudi';
    
    $message = $lang === 'ar' ? 
        "مرحباً،\n\nلقد طلبت إعادة تعيين كلمة المرور لحسابك في CreativeSaudi.\n\nرمز التحقق الخاص بك هو: $code\n\nهذا الرمز صالح لمدة ساعة واحدة.\n\nإذا لم تطلب إعادة تعيين كلمة المرور، يرجى تجاهل هذا البريد.\n\nشكراً،\nفريق CreativeSaudi" :
        "Hello,\n\nYou have requested to reset your password for your CreativeSaudi account.\n\nYour verification code is: $code\n\nThis code is valid for 1 hour.\n\nIf you did not request a password reset, please ignore this email.\n\nThank you,\nCreativeSaudi Team";
    
    $headers = "From: noreply@creativesaudi.com\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    
    // In a real application, use PHPMailer or a mail service API
    // For now, we'll simulate sending by logging
    error_log("Password reset email sent to $email with code: $code");
    
    // Simulate email sending (always returns true for demo)
    // In production, replace with: return mail($email, $subject, $message, $headers);
    return true;
}

/**
 * Generate a 6-digit verification code
 */
function generateVerificationCode() {
    return str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
}
