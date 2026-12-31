# My account: design

Approved 31 December 2026. Covers AUTH-16 (except the header menu), AUTH-17, AUTH-18 and the password part of AUTH-41.

**Why:** staff keep their own details up to date and change their password without "Forgot password".

**What:** "My account" in the sidebar under Dashboard, for every staff type, opening one page with two forms.

- My profile: edit full name (required) and phone (optional). Email and user type are read only. The top bar shows a new name at once.
- Change password: current password, then the new one twice. Same rules as password reset. Wrong guesses at the current password are limited.
- After a password change the user's other sessions end and this one stays, the "password changed" email is sent, and the change is recorded in `auth_events`.
- Logout stays in the top bar.

**Not included:** changing email or user type, a drop-down account menu, rider profiles.

**Approaches**

- One page with both forms (chosen): two short forms, one menu entry.
- Separate My profile and Change password pages: more navigation for no gain.
- End other sessions on a password change (chosen, open point B4): shuts out anyone who knew the old password. Keeping them is more convenient but leaves an intruder signed in.
