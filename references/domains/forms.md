# Forms

## Route A

- `get-form-config` reads fields and actions.
- `update-form-fields` and `update-form-actions` change them.
- `list-form-submissions` reads saved entries. Treat them as personal data: don't print or export them unless the user asks.

## Route B

The element is `form`. Its keys, from the control defaults and real data (`capture.php form`):
- `fields`: list of `[ 'id' => <6 chars>, 'type' => 'text|email|textarea|tel|number|checkbox|radio|select|file|datepicker|password|hidden|image|rememberme|html', 'label', 'placeholder', 'required' => true, 'options' (one per line, for choice fields) ]`. These are the 2.4.6 types; `schema.php form fields full` lists the installed version's;
- `actions`: an ordered list such as `[ 'email', 'save-submission', 'redirect', 'webhook', 'mailchimp', 'sendgrid', 'login', 'registration', 'create-post', 'update-post', 'custom' ]`;
- email: `emailTo` (`admin_email` or `custom` + `emailToCustom`), `emailSubject`, `emailContent` (`{{all_fields}}`, or `{{field_id}}` tags), `fromName`, `htmlEmail`;
- messages: `successMessage`, `emailErrorMessage`;
- spam: `enableRecaptcha`, `enableTurnstile`, `enableHCaptcha` (each needs its keys set under Bricks › Settings › API keys);
- submissions: `submissionFormName`, `submissionSaveIp`, `submissionMaxEntries`, `submissionDupEntries`.

## Best practice and gotchas (Academy)

- **Order matters:** "If an action fails, execution of all subsequent form actions is halted." Bricks always moves Redirect to the end.
- **Save submissions** needs the global setting first (Bricks › Settings › General › Form submissions), which creates the `bricks_form_submissions` table. Max-entry and duplicate checks fail the submission and halt later actions.
- HTML and honeypot fields are not saved.
- `registrationRole`: choose from the builder's list; options are filtered at runtime (2.4.3).
- Keep field ids stable once a form is live: email templates, webhooks and saved submissions refer to them.
- Accessibility: every field needs a visible label, or at least a programmatic one. Placeholders are not labels.

**2.4 / 2.5 additions:**
- **Password confirmation (2.4):** "Mark as confirmation password" plus the main field's id. Both fields must still be Required.
- **Field descriptions (2.5):** wired with `aria-describedby`. Not on hidden, HTML or honeypot fields.
- **Action conditions (2.5):** run an action only when a field matches, e.g. Mailchimp only when the consent box is checked. Incomplete rules don't run.
- **A Select field rejects multiple values (2.5)** unless the `bricks/form/select/allow_multiple` filter allows them.
- **Datepicker:** a time only (2.5) needs Enable time plus Disable calendar. Save it with text sanitising.
- **Create post / Update post (2.1):**
  - Capability checks run on render and on submit.
  - Never turn on "Disable capability checks" for an open form.
  - Taxonomy fields submit term ids.
  - Featured images need media-library uploads.
- **Custom login, registration and reset pages:**
  - Bricks › Settings › General.
  - The registration role can never be an administrator.
  - `?brx_use_wp_login=1` bypasses the custom login page for 5 minutes, so know it before locking `wp-login.php`.
- Forms submit only on the frontend; testing in the builder does nothing.

## Checking

- Submit the form on a local or staging copy (never live without permission) and confirm each action: the email arrives (Local: Mailpit), the submission is saved, the redirect works.
- Watch the network response for `"success": true`.
- Re-run `get-form-config` and compare with what you intended.
