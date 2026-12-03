const nodemailer = require('nodemailer');

function isSmtpConfigured() {
  return Boolean(process.env.SMTP_USER && process.env.SMTP_PASS);
}

function createTransporter() {
  return nodemailer.createTransport({
    host: process.env.SMTP_HOST || 'smtp.gmail.com',
    port: Number(process.env.SMTP_PORT) || 587,
    secure: process.env.SMTP_SECURE === 'true',
    auth: {
      user: process.env.SMTP_USER,
      pass: process.env.SMTP_PASS
    }
  });
}

async function sendVerificationEmail(toEmail, verificationLink) {
  if (!isSmtpConfigured()) {
    console.warn(`[Mailer] SMTP chưa cấu hình (SMTP_USER/SMTP_PASS trống). Link xác thực cho ${toEmail}: ${verificationLink}`);
    return { sent: false, fallback: true };
  }

  const transporter = createTransporter();
  await transporter.sendMail({
    from: process.env.SMTP_FROM || process.env.SMTP_USER,
    to: toEmail,
    subject: 'Quản lý chi tiêu - Xác thực tài khoản của bạn',
    html: `
      <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;">
        <h2 style="color:#4f46e5;margin-top:0;">Chào mừng bạn đến với Quản lý chi tiêu!</h2>
        <p>Vui lòng bấm vào nút bên dưới để xác thực địa chỉ email và kích hoạt tài khoản quản lý chi tiêu cá nhân của bạn:</p>
        <div style="text-align:center;margin:24px 0;">
          <a href="${verificationLink}" style="background:#4f46e5;color:#ffffff;padding:12px 24px;border-radius:8px;text-decoration:none;font-weight:bold;display:inline-block;">
            Xác thực Email ngay
          </a>
        </div>
        <p style="font-size:13px;color:#64748b;">Nếu nút không hoạt động, hãy copy đường dẫn sau vào trình duyệt:<br>
        <a href="${verificationLink}">${verificationLink}</a></p>
      </div>
    `
  });

  return { sent: true, fallback: false };
}

async function sendOtpEmail(toEmail, otp) {
  if (!isSmtpConfigured()) {
    console.warn(`[Mailer] SMTP chưa cấu hình (SMTP_USER/SMTP_PASS trống). OTP cho ${toEmail}: ${otp}`);
    return { sent: false, fallback: true };
  }

  const transporter = createTransporter();
  await transporter.sendMail({
    from: process.env.SMTP_FROM || process.env.SMTP_USER,
    to: toEmail,
    subject: 'Quản lý chi tiêu - Mã OTP khôi phục mật khẩu',
    html: `
      <div style="font-family:Arial,sans-serif;max-width:520px;margin:0 auto;padding:24px;border:1px solid #e2e8f0;border-radius:12px;">
        <h2 style="color:#4f46e5;margin-top:0;">Yêu cầu đặt lại mật khẩu</h2>
        <p>Mã OTP khôi phục mật khẩu của bạn là (hiệu lực 15 phút):</p>
        <div style="font-size:32px;font-weight:bold;letter-spacing:6px;color:#0f172a;background:#f8fafc;padding:16px;text-align:center;border-radius:8px;margin:16px 0;">
          ${otp}
        </div>
        <p style="font-size:13px;color:#64748b;">Nếu bạn không thực hiện yêu cầu này, vui lòng bỏ qua email.</p>
      </div>
    `
  });

  return { sent: true, fallback: false };
}

module.exports = { sendVerificationEmail, sendOtpEmail, isSmtpConfigured };
