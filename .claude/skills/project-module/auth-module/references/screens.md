# Screens

From the V2 wireframes. They are grey wireframes: follow their layout and words, and take colours from the frontend theme.

## Shared layout, screens 01 to 05

Two equal halves.

- **Left panel:** logo at the top, illustration or product image in the middle, then "Pharmacy to doorstep, in one place" and "Manage prescriptions, stock and deliveries from a single dashboard."
- **Right panel:** the form, centred, in a narrow column. Labels above fields, full-width main button.

The logo and illustration are placeholders. Ask for the real files; do not invent them.

## 01 Login

- Heading "Admin log in", text "Sign in to the MedPoint admin panel."
- Email, placeholder `name@example.com`
- Password, placeholder "Enter password", with an eye icon and "Show" inside the field. "Forgot password?" is on the label row, at the right
- Checkbox "Remember me", button "Log in"
- No register link

**01a Wrong details:** both fields get a red border. One message with a warning icon under the password field. The email stays filled in.

## 02 Forgot Password

- "Forgot password?", "Enter your email and we'll send you a reset link."
- Email, button "Send reset link", link "← Back to log in"

## 03 Reset Link Sent

- "Check your email", then the AUTH-10 message with the typed email
- Links "Didn't get it? Resend link" and "← Back to log in"
- Leave out the "Open reset link (prototype)" button. It exists only for the click-through

## 04 Reset Password

- "Create new password", "Use at least 8 characters, different from your old password."
- "New password", placeholder "Enter new password", with Show
- "Confirm password", placeholder "Re-enter new password", with Show
- Button "Reset password", link "← Back to log in"

## 05 Password Reset Successful

- Blue card with a tick in a circle, "Password updated", "Your password has been changed. Log in with your new password."
- White button "Back to log in"

## 07 Account menu

Not in the wireframe PDF supplied. AUTH-16 lists its contents.

## No design yet

Ask before inventing a layout. If told to go ahead, reuse the layouts above.

- Users & roles: drawn on 1 January 2027, see `users-roles-module`
- Set password from an invite link
- Expired or used link
- Errors on Reset Password
- My profile, Change password
- Rider app: sign in, wrong PIN, PIN locked, choose a new PIN
- Activity logs: drawn on 1 January 2027, see `activity-logs-module`
- Session ended, no permission
- Add rider with a temporary PIN, Reset PIN
- Empty or badly formed email and empty password on Login
