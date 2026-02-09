# Support Guide - Gift Tracking Feature

## Overview

This guide provides comprehensive support information for the Gift Tracking feature. It's designed for customer support teams, help desk staff, and community moderators to quickly resolve user issues.

**Feature Version:** 1.0  
**Launch Date:** February 2026  
**Support Level:** Standard (24-hour response time)

---

## Table of Contents

1. [Quick Reference](#quick-reference)
2. [Common User Questions](#common-user-questions)
3. [Troubleshooting Guide](#troubleshooting-guide)
4. [Known Issues & Workarounds](#known-issues--workarounds)
5. [Escalation Procedures](#escalation-procedures)
6. [Support Scripts](#support-scripts)
7. [Training Materials](#training-materials)

---

## Quick Reference

### Feature Capabilities

✅ **What Users Can Do:**

- Track gifts received from others
- Track gifts given to others
- Link gifts to life events (birthdays, weddings, etc.)
- Mark thank you notes as sent
- Track gift ideas (future purchases)
- Search and filter gifts
- Add gift details (price, description, occasion, date)

❌ **What Users Cannot Do:**

- Upload photos directly (URL links only)
- Track gifts for non-contacts (must add contact first)
- Export gift lists (coming in future update)
- Set reminders for thank you notes (use Tasks feature instead)
- Track group gifts with multiple givers/recipients

### Permissions Required

| Action           | Required Permission |
| ---------------- | ------------------- |
| View gifts       | VIEW or higher      |
| Add gift         | EDIT or MANAGE      |
| Edit gift        | EDIT or MANAGE      |
| Delete gift      | MANAGE only         |
| Toggle thank you | EDIT or MANAGE      |

---

## Common User Questions

### Q1: "How do I add a gift?"

**Answer:**

1. Go to the contact's page
2. Click the "Gifts" tab
3. Click the "Add Gift" button
4. Fill in the form:
   - **Required:** Gift name, Type (received/given), Giver/Recipient
   - **Optional:** Description, price, occasion, date
5. Click "Save"

**See also:** USER_DOCUMENTATION.md § Adding Gifts

---

### Q2: "Why can't I see the Gifts tab?"

**Answer:**
You need at least VIEW permission on the vault. Check:

1. Are you logged in?
2. Do you have access to this vault?
3. Is this contact in a vault you have access to?

**Troubleshooting:**

```
Ask user: "Can you see other tabs like Notes or Calls?"
- If YES: Bug - escalate to development
- If NO: Permission issue - check vault access
```

---

### Q3: "How do I link a gift to a birthday party?"

**Answer:**
**Option 1 - From Gift Form:**

1. When creating/editing a gift
2. Look for "Life Event" dropdown
3. Select the birthday party event
4. Save

**Option 2 - From Life Event:**

1. Go to the birthday party event page
2. Scroll to "Gifts" section
3. Click "Add Gift"
4. The event will be automatically linked

---

### Q4: "Can I upload photos of gifts?"

**Answer:**
Not directly yet, but you can:

1. Upload photo to image hosting (Imgur, Dropbox, etc.)
2. Copy the image URL
3. Paste into the "URL" field when adding/editing gift

**Coming soon:** Direct photo upload is on the roadmap

---

### Q5: "How do I track thank you notes?"

**Answer:**
For **received gifts** only:

1. Go to the contact's Gifts tab
2. Find the gift you want to mark
3. Click the "Thank You" toggle/checkbox
4. Status changes to "Thank You Sent ✓"

**Note:** This feature only works for gifts you've received (type: "received"), not gifts you've given.

---

### Q6: "I deleted a gift by mistake. Can I recover it?"

**Answer:**
Unfortunately, deleted gifts cannot be recovered through the UI.

**For Admin/Technical Support:**
If recent (< 24 hours) and backups exist:

```bash
# Check if backup contains the gift
# Contact technical team for database restore
```

**Prevention tip:** Tell user about confirmation dialog - always read carefully before confirming delete.

---

### Q7: "Can I see all gifts across all my contacts?"

**Answer:**
Not yet. Currently, gifts are viewed per contact only.

**Workaround:**

1. Use search within each contact's gift list
2. Or navigate through contacts to see their gifts

**Coming soon:** Global gift view is planned for future update

---

### Q8: "Why can't I mark a gift I gave as 'thank you sent'?"

**Answer:**
The "thank you" feature is only for gifts you've **received**, not given.

**Explanation:**

- When someone gives YOU a gift, you send them a thank you note
- When you give someone else a gift, THEY send you a thank you note

If you want to track whether you received a thank you for a gift you gave, use the Notes field.

---

### Q9: "Can I track a gift from multiple people?"

**Answer:**
Currently, each gift has one giver and one recipient.

**Workarounds:**

1. **Option A:** Create separate gift entries for each person
2. **Option B:** Choose one person as giver, list others in description:
   - Giver: John Smith
   - Description: "From John, Mary, and Peter - Kitchen mixer set"

---

### Q10: "How do I filter gifts by occasion?"

**Answer:**

1. Go to contact's Gifts tab
2. Look for "Filter" or "Occasion" dropdown at top
3. Select occasion (Birthday, Christmas, etc.)
4. Gifts filter automatically

**Clear filter:** Select "All Occasions" to show everything again

---

## Troubleshooting Guide

### Issue: "I can't add a gift - the save button is disabled"

**Diagnosis Steps:**

1. Check required fields filled in:
   - Gift name
   - Type (received/given)
   - Giver (if type=received) OR Recipient (if type=given)
2. Check for error messages in red
3. Check browser console for JavaScript errors

**Solution:**

- Ensure all required fields have values
- If still disabled, refresh the page and try again
- If persists, try different browser

**Escalate if:** Problem occurs in multiple browsers

---

### Issue: "Gifts aren't showing up after I add them"

**Diagnosis Steps:**

1. Confirm gift was saved (should see success message)
2. Refresh the page (F5 or Ctrl+R)
3. Check if filters are applied (might be hiding new gift)
4. Check browser console for errors

**Solution:**

```
Try:
1. Clear browser cache (Ctrl+Shift+Del)
2. Hard refresh (Ctrl+F5)
3. Log out and log back in
4. Try different browser
```

**Escalate if:** Gift exists in database but not visible in UI

**Admin Check:**

```bash
php artisan tinker --execute="
  \$gift = \App\Models\Gift::where('contact_id', 'CONTACT_UUID')->latest()->first();
  echo 'Last gift: ' . (\$gift ? \$gift->name : 'none') . PHP_EOL;
"
```

---

### Issue: "I get an error when trying to save a gift"

**Common Error Messages:**

**"The contact field is required"**

- **Cause:** Contact not properly selected
- **Solution:** Reload page, select contact again

**"The giver field is required when type is received"**

- **Cause:** Gift type is "received" but no giver selected
- **Solution:** Select the person who gave you the gift

**"Unauthorized" or "403 Forbidden"**

- **Cause:** Insufficient permissions
- **Solution:** Check vault permissions (need EDIT or MANAGE)

**"500 Internal Server Error"**

- **Cause:** Server-side error
- **Solution:** Try again in a few minutes
- **Escalate:** If persists, report to technical team

---

### Issue: "Search isn't finding my gift"

**Diagnosis:**

1. Confirm gift name/description
2. Check spelling
3. Search is case-insensitive
4. Search looks in: gift name, description

**Solution:**

- Try broader search terms
- Check if gift is under different contact
- Clear filters (might be hiding result)

**Limitation:** Search is client-side, so only searches visible gifts (current contact only)

---

### Issue: "Thank you toggle not working"

**Diagnosis Steps:**

1. Check gift type - must be "received"
2. Check permissions - need EDIT or MANAGE
3. Check for error in browser console

**Solution:**

```
If gift type is "given":
- Explain: Thank you feature only works for received gifts
- User cannot toggle this for given gifts

If gift type is "received" and still not working:
- Try refreshing page
- Check vault permissions
- Escalate if issue persists
```

---

### Issue: "Life event link not working"

**Diagnosis:**

1. Does the life event exist?
2. Is it for the correct contact?
3. Does user have permission to see life events?

**Solution:**

- Verify life event exists in contact's timeline
- If event is deleted, link will show "Not found"
- Recommend creating life event first, then linking gift

---

## Known Issues & Workarounds

### Issue: Performance with 100+ gifts

**Status:** Known limitation  
**Impact:** Page may load slowly with 100+ gifts  
**Workaround:** Use pagination (20 gifts per page)  
**ETA for fix:** Not scheduled (rare scenario)

---

### Issue: No bulk operations

**Status:** Feature not implemented  
**Impact:** Users must add/edit/delete gifts one at a time  
**Workaround:** None currently  
**ETA for fix:** Planned for Q3 2026

---

### Issue: No photo upload

**Status:** Feature not implemented  
**Impact:** Users must use external image hosting  
**Workaround:** Use URL field to link to external images  
**ETA for fix:** Planned for Q2 2026

---

### Issue: No global gift view

**Status:** Feature not implemented  
**Impact:** Users must view gifts per contact  
**Workaround:** Navigate between contacts  
**ETA for fix:** Planned for Q4 2026

---

## Escalation Procedures

### Level 1: Standard Support (You)

**Handle:**

- Common questions (see FAQs above)
- Simple troubleshooting (refresh, cache clear)
- Feature education
- Workarounds for known issues

**Response Time:** 24 hours  
**Escalate:** If issue not resolved within 2 attempts

---

### Level 2: Technical Support

**Handle:**

- Complex bugs
- Database issues
- Permission problems
- Integration issues

**Response Time:** 48 hours  
**Escalate:** If requires code change or affects multiple users

**Escalation Template:**

```
Subject: Gift Tracking Issue - [Brief Description]

User: [email]
Issue: [Detailed description]
Steps to Reproduce:
1. [Step 1]
2. [Step 2]
3. [Step 3]

Expected: [What should happen]
Actual: [What actually happens]

Troubleshooting Attempted:
- [Action 1]
- [Action 2]

Browser: [Chrome/Firefox/Safari]
OS: [Windows/Mac/Linux]
Account ID: [if available]
Contact ID: [if applicable]
Gift ID: [if applicable]

Urgency: [Low/Medium/High]
```

---

### Level 3: Development Team

**Handle:**

- Bugs requiring code fixes
- Feature requests
- Security issues
- Data corruption

**Response Time:** Variable (based on priority)  
**Contact:** dev-team@monica.app or GitHub issues

---

## Support Scripts

### Script 1: Basic Troubleshooting

```
Hello [User],

Thank you for contacting Monica support about the Gift Tracking feature.

Let's try these basic troubleshooting steps:

1. Clear your browser cache:
   - Chrome: Ctrl+Shift+Del → Select "Cached images and files" → Clear data
   - Firefox: Ctrl+Shift+Del → Select "Cache" → Clear Now
   - Safari: Cmd+Option+E

2. Refresh the page (Ctrl+R or F5)

3. If issue persists, try logging out and back in

Please let me know if this resolves the issue or if you need further assistance.

Best regards,
[Your Name]
Monica Support Team
```

---

### Script 2: Permission Issue

```
Hello [User],

Thank you for reaching out. It appears you may not have the necessary permissions to [add/edit/delete] gifts.

To add or edit gifts, you need at least EDIT permission on the vault.
To delete gifts, you need MANAGE permission.

Please check with the vault owner or administrator to adjust your permissions.

If you believe you should have access, please reply with:
- The vault name
- Your role in the vault

We'll investigate further and assist you.

Best regards,
[Your Name]
Monica Support Team
```

---

### Script 3: Feature Not Available

```
Hello [User],

Thank you for your interest in [feature]!

This feature is not currently available in the Gift Tracking feature, but it's on our roadmap for [timeframe].

In the meantime, here's a workaround:
[Describe workaround]

We appreciate your patience and feedback! If you'd like to be notified when this feature is released, please let me know.

Best regards,
[Your Name]
Monica Support Team
```

---

### Script 4: Bug Escalation

```
Hello [User],

Thank you for reporting this issue. I've escalated it to our technical team for investigation.

Your ticket number is: #[TICKET_NUMBER]

Our team will review this and get back to you within 48 hours. We may contact you for additional information.

In the meantime, here's a workaround if applicable:
[Workaround or "None available"]

We appreciate your patience!

Best regards,
[Your Name]
Monica Support Team
```

---

## Training Materials

### Support Team Onboarding Checklist

**Before Handling Gift Tracking Issues:**

- [ ] Read USER_DOCUMENTATION.md completely
- [ ] Create test gifts in staging environment
- [ ] Practice all basic operations:
  - [ ] Add received gift
  - [ ] Add given gift
  - [ ] Add gift idea
  - [ ] Link gift to life event
  - [ ] Toggle thank you status
  - [ ] Edit gift
  - [ ] Delete gift
  - [ ] Search gifts
  - [ ] Filter gifts
- [ ] Review common error messages
- [ ] Practice troubleshooting steps
- [ ] Review escalation procedures

---

### Quick Training Module (15 minutes)

**Module: Gift Tracking Basics**

**Learning Objectives:**

1. Understand what the Gift Tracking feature does
2. Know how to add a basic gift
3. Understand permission requirements
4. Handle 5 most common user questions

**Hands-On Exercise:**

```
1. Log into staging environment
2. Navigate to test contact "John Doe"
3. Add a received gift from "Jane Smith":
   - Name: "Book - The Great Gatsby"
   - Description: "Birthday present"
   - Occasion: Birthday
   - Price: $15
4. Mark thank you note as sent
5. Filter gifts by Birthday occasion
6. Edit the gift to add a note
7. Delete the gift
```

**Quiz:**

1. What permission is required to add a gift? (Answer: EDIT or MANAGE)
2. Can you mark thank you sent for a gift you gave? (Answer: No, only received)
3. How do you link a gift to a life event? (Answer: Select from dropdown or add from event page)

---

### Advanced Troubleshooting Guide (Internal Only)

**Database Queries for Support:**

**Check if gift exists:**

```bash
php artisan tinker --execute="
  \$gift = \App\Models\Gift::find([GIFT_ID]);
  echo \$gift ? 'Found: ' . \$gift->name : 'Not found';
"
```

**Check user permissions:**

```bash
php artisan tinker --execute="
  \$user = \App\Models\User::where('email', '[USER_EMAIL]')->first();
  \$vault = \App\Models\Vault::find([VAULT_ID]);
  echo 'Permission: ' . \$vault->users()->where('user_id', \$user->id)->first()->permission;
"
```

**Count gifts for contact:**

```bash
php artisan tinker --execute="
  \$count = \App\Models\Gift::where('contact_id', '[CONTACT_UUID]')->count();
  echo 'Total gifts: ' . \$count;
"
```

**Find gifts with issues:**

```bash
php artisan tinker --execute="
  // Gifts missing required relationships
  \$orphaned = \App\Models\Gift::whereNull('contact_id')->count();
  echo 'Orphaned gifts: ' . \$orphaned;
"
```

---

## Support Metrics

### Target Response Times

| Priority | First Response | Resolution |
| -------- | -------------- | ---------- |
| Critical | 2 hours        | 24 hours   |
| High     | 8 hours        | 48 hours   |
| Medium   | 24 hours       | 5 days     |
| Low      | 48 hours       | 10 days    |

---

### Common Issue Frequency (Estimated)

| Issue                      | Expected Frequency | Difficulty |
| -------------------------- | ------------------ | ---------- |
| "How do I add a gift?"     | 40%                | Easy       |
| Permission issues          | 20%                | Medium     |
| "Can't find gift"          | 15%                | Easy       |
| Feature requests           | 10%                | Easy       |
| Thank you toggle confusion | 8%                 | Easy       |
| Actual bugs                | 5%                 | Hard       |
| Other                      | 2%                 | Variable   |

---

### Support Resources

**Internal:**

- USER_DOCUMENTATION.md - User-facing documentation
- API_CONTRACTS.md - Technical API details
- DEPLOYMENT_CHECKLIST.md - Deployment info
- This guide (SUPPORT_GUIDE.md)

**External:**

- Community Forum: https://community.monica.app
- GitHub Issues: https://github.com/monicahq/monica/issues
- Documentation: https://monica.app/docs

---

## Frequently Asked Technical Questions

### Q: "What database tables are used?"

**Answer:**

- `gifts` - Main gift records
- `gift_occasions` - Occasions (Birthday, Christmas, etc.)
- `gift_states` - States (Idea, Purchased, Given, Received)

Related tables:

- `contacts` - Gift giver/recipient
- `life_events` - Optional event link
- `currencies` - Optional price currency

---

### Q: "What happens when a contact is deleted?"

**Answer:**
Gifts are cascade deleted when the **primary contact** is deleted.

If a gift's **giver or recipient** is deleted, those fields are set to NULL (gift remains).

---

### Q: "Can admins see all users' gifts?"

**Answer:**
Only if they have access to the vault. Gifts follow vault permissions.

---

### Q: "Is there an API for gifts?"

**Answer:**
Not currently. Gifts are only accessible via web UI.

API access is planned for future release.

---

## Contact Information

### Support Channels

**Email:** support@monica.app  
**Response Time:** 24-48 hours

**Community Forum:** https://community.monica.app/c/support  
**Response Time:** Community-driven (hours to days)

**GitHub Issues:** https://github.com/monicahq/monica/issues  
**For:** Bug reports and feature requests

---

### Internal Escalation

**Technical Support:** tech-support@monica.app  
**Development Team:** dev-team@monica.app  
**On-Call (Emergencies):** [Internal contact info]

---

## Changelog

### Version 1.0 (February 2026)

- Initial release
- Basic gift tracking (received/given)
- Life event linking
- Thank you note tracking
- Client-side filtering

### Planned Updates

**Q2 2026:**

- Photo upload support
- API access

**Q3 2026:**

- Bulk operations
- Gift statistics

**Q4 2026:**

- Global gift view
- Export functionality

---

**Support Guide Version:** 1.0  
**Last Updated:** February 8, 2026  
**Next Review:** March 8, 2026  
**Status:** Ready for Production
