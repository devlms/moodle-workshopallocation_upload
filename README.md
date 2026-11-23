# Upload workshop allocations (workshopallocation_upload)

Decide who reviews whom in a Moodle Workshop with a list: upload a CSV, Excel (.xlsx) or LibreOffice (.ods) file, or paste two columns from a spreadsheet. Moodle's Workshop offers manual allocation (one pair at a time) and random allocation; this adds the third way teachers keep asking for.

## Use it

1. In the workshop, open **Submissions allocation** and choose **Upload allocations**.
2. Give the list: one row per pair, with a `reviewer` column and an `author` column.
   ```
   reviewer,author
   ben@example.com,ana@example.com
   ana@example.com,ben@example.com
   ```
3. Choose how users are identified: email address, username or ID number.
4. Press **Allocate**. Every pair added is listed, and every row that could not be used says why (unknown user, no submission, cannot review, self-review not allowed).

**Download the current allocations** gives the existing pairs as CSV, to edit and upload again.

## Good to know

- Pairs already there are kept, never duplicated.
- **Remove allocations that are not in the list** makes the list the whole truth, except for assessments already graded: those are kept and reported.
- Tabs, commas and semicolons all work, so Excel files saved in any language are fine. CSV files must be UTF-8 (Excel: "CSV UTF-8"); .xlsx and .ods files need nothing special.
- Self-assessment pairs are accepted only when the workshop allows self-assessment.
- Who can use it: anyone with `mod/workshop:allocate` (teachers by default). Nothing is stored by this plugin; allocations are Workshop's own records.

Moodle 4.5 to 5.3. Built by DevLMS: https://devlms.com
