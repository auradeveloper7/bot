# Agent Handoff

Update this file **only** when:

- switching agents,
- pausing mid-task, or
- saving a version («تا اینجا ذخیره کن»).

## Current

- **State:** Idle — no active task
- **Active task:** —
- **Next:** TASK-025 (not created yet; assign when ready)
- **Product notes:** Mini App downloads at `/m/{slug}/downloads`; order files at `/m/{slug}/orders/{orderNumber}/files/{file}/download` (throttled); DigitalDeliveryService owns eligibility
- **Blockers:** none
- **Next agent instruction:** read handoff files **only** if the user explicitly asks

## Notes for resume

- Do not commit/push/tag unless the user asks
- Folder rename `bot` → `aura` deferred until project end
- Do not create TASK-025 file until the user requests it
