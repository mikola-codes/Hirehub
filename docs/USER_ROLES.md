# HireHub — User Roles & Permissions

Access control is enforced by `includes/auth-guard.php` (`require_login()`, `require_role()`, `require_guest()`). Unauthorized requests receive HTTP `403 Forbidden` or redirect to `auth/login.php`.

| Capability | Public / Guest | Job Seeker (`seeker`) | Employer (`employer`) | Administrator (`admin`) |
| :--- | :---: | :---: | :---: | :---: |
| Browse approved, non-expired jobs & companies | Yes | Yes | Yes | Yes |
| Submit contact inquiry (`contact.php`) | Yes | Yes | Yes | Yes |
| Register & Log In | Yes | Redirected | Redirected | Redirected |
| Manage seeker profile, photo, skills, edu/exp | No | Yes | No | No |
| Upload/manage PDF resumes (`private_uploads/`) | No | Yes | No | No |
| Verify campus email badge | No | Yes | No | No |
| Apply, bookmark, withdraw, reapply | No | Yes | No | No |
| Manage company profile & logo | No | No | Yes | No |
| Upload business verification documents | No | No | Yes | No |
| Create/edit/archive job listings | No | No | Yes | No |
| Review applicants, notes, interviews, export CSV | No | No | Yes | No |
| Download applicant resumes (`download.php`) | No | Own only | Applied jobs only | All |
| Download employer verification docs | No | No | Own only | All |
| Approve/reject employers & job posts | No | No | No | Yes |
| Manage users, categories, messages, audit logs, export CSV | No | No | No | Yes |
| Toggle Dark/Light Mode in Account Settings | Navbar only | Yes | Yes | Yes |
