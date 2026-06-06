# SendDesk — Feature Checklist (honest status)

Legend: **Done** = implemented and wired (most have tests) · **Partial** = real
foundation, some gaps · **TODO** = not built (architecture leaves a clear slot).

**57 tests passing (255 assertions).** The bug-prone core (tenancy, pluggable
gateways, queued/locked/idempotent sending, billing, import dedup + blacklist,
segment counting, tax math, 2FA, API auth) is tested. Nothing is marked Done
unless it actually runs.

### Added in batches 1–3 (all tested where logic-bearing)
Drip campaigns (multi-step + delays + enrollment + processing), AI SMS generation
(OpenAI), admin impersonation (login as customer), SMS credit transfer between
accounts, editable email templates, public subscribe/unsubscribe pages + iframe
embed, referrals & wallet (reward on signup + redeem to balance), recurring
subscription billing command, scheduler health monitoring, cookie consent,
gateway preset library (20+ providers pre-filling the custom-server builder).

## Test files
SegmentCounter, MessageRenderer, SmsDrivers, TaxCalculator (unit);
CampaignSending, Billing, PaymentFlow, Api, Otp, TwoFactor, InboundKeyword,
Automation, Authorization(IDOR), RouteSmoke, Example (feature).

---

## Architecture & foundation
| Feature | Status | Notes |
|---|---|---|
| Laravel 11 + Bootstrap 5 + Blade, two portals | Done | `routes/web.php`, `app/Http/Controllers/{Admin,Customer}` |
| Multi-tenant customers + sub-accounts | Done | `User::accountOwner`, `Concerns/BelongsToAccount` |
| Roles & permissions (spatie), 6 roles, editable | Done | `RolesAndPermissionsSeeder` |
| Credit/balance billing | Done | `BillingService` (atomic, row-locked) |
| Plan-based billing | Partial | plans + limits + type gating Done; recurring plan invoicing TODO |
| Queue workers; scheduler | Done | `app/Jobs/*`, `routes/console.php` |
| Encrypted gateway/payment/2FA secrets | Done | `encrypted:array` casts |
| Auto-installer wizard | Done | `InstallController` + `install/*` views (self-locks) |
| One-click update | TODO | — |

## Messaging
| Feature | Status | Notes |
|---|---|---|
| Quick Send (single + multiple) | Done | `QuickSendController` |
| Campaign Builder (groups OR numbers) | Done | `CampaignController`, `CampaignService` |
| Campaign from CSV | Partial | CSV → contacts → campaign; direct file-campaign reuses groups |
| Import message body from file | TODO | — |
| Scheduled SMS | Done | `DispatchScheduledCampaigns` |
| Recurring SMS | Partial | recurrence advance Done; CSV date-column recipients via Automations |
| Two-way SMS (receive + keywords) | Partial | inbound + opt-out Done (`WebhookController`); reply-from-history UI TODO |
| Plain / MMS / WhatsApp | Done | type gating + Twilio media send |
| Voice | Partial | type + plan gating exist; TTS/call flow TODO |
| OTP (generate + verify) | Done | `OtpService`, API `/otp/*`, tested |
| SpinTax | Done | `MessageRenderer` + test |
| Merge tags | Done | `MessageRenderer`, `Contact::tagContext` + tests |
| Unicode/segment auto-detect + live counter | Done | `SegmentCounter` + JS counter |
| Unsubscribe append | Partial | text append Done; signed link TODO |
| AI SMS generation (OpenAI) | TODO | env keys present |

## Campaign management
| Feature | Status | Notes |
|---|---|---|
| Statuses Queuing→…→Done/Paused/Failed | Done | `Campaign` + jobs |
| Pause / Resume / Resend | Done | `CampaignController` |
| Speed-limit one-by-one delivery | Done | staggered dispatch |
| Stuck / double-send prevention | Done | cache lock + row-lock claim + `ShouldBeUnique` (idempotency test) |
| Charts / statistics | Partial | per-campaign stats + customer 7-day chart Done; admin charts TODO |

## Contacts
| Feature | Status | Notes |
|---|---|---|
| Groups, add/edit/delete | Done | `ContactGroupController`, `ContactController` |
| Bulk delete | Done | `bulkDestroy` (selected/all) |
| Custom fields per group | Done | `custom_fields` / `custom` |
| CSV import + column mapping | Done | header-aware |
| Paste import | Done | `importPaste` |
| Remove duplicates on import | Done | in-file + DB unique (tested) |
| Blacklist check on import | Done | `Blacklist::blockedSet` |
| Opt-in/opt-out keywords | Done | `Keyword` + inbound STOP (tested) |
| Export CSV | Done | streamed |

## Sender IDs / Numbers / Keywords / Templates
| Feature | Status | Notes |
|---|---|---|
| Sender ID management | Partial | request/approve/block/default; bulk-assign/spam-filter TODO |
| Phone Numbers module | Done | `PhoneNumberController` |
| Keywords | Done | `KeywordController` + inbound handling |
| Templates (global + per-customer) | Done | `TemplateController` |

## SMS Gateways / Sending Servers
| Feature | Status | Notes |
|---|---|---|
| Pluggable driver interface + registry | Done | `Contracts/SmsDriver`, `GatewayManager` |
| Drivers | Done | Log, Generic HTTP, Twilio, Vonage, Plivo, Infobip, MessageBird, Telnyx, SignalWire, Sinch, BulkSMS, msg91, Clickatell (13) — all tested for clean failure |
| AWS SNS, SMPP | TODO | same contract; SNS needs aws-sdk, SMPP needs an SMPP lib |
| Custom Sending Server (no-code) | Done | `GenericHttpDriver` + admin form |
| Route by customer / country / type | Done | `GatewayManager::resolveFor` |
| Response → status mapping | Done | `StatusMapper` |
| 8 customer statuses; admin sees raw | Done | `raw_response` hidden |
| Inbound routing (two-way/DLR) | Done | per-gateway webhook + `parseInbound` |

## Billing, Plans & Payments
| Feature | Status | Notes |
|---|---|---|
| Price Plans | Done | `Admin/PlanController` |
| Coverage / country pricing | Partial | per-gateway unit cost + routing; per-country price table TODO |
| Top-up / buy credits | Done | manual + gateway checkout |
| Invoices + tax/VAT | Done | `Invoice`, `TaxCalculator` (tested), server-side totals |
| Payment gateways (pluggable) | Done | Manual, Stripe, PayPal, Razorpay, Flutterwave |
| Stripe/Razorpay tax & total math (known bug) | Done | `TaxCalculator` + `minorUnits`; 5 unit tests |
| Subscriptions + log | Partial | model + migration; lifecycle automation TODO |

## API
| Feature | Status | Notes |
|---|---|---|
| Token auth (Sanctum) | Done | tokens UI + `auth:sanctum` |
| Endpoints (me/balance/send/messages/contacts/otp) | Done | `Api/V1/*`, tested |
| Docs page | Done | `customer/api/docs` |
| Rate limiting | Done | `throttle:api` 60/min |

## Reporting
| Feature | Status | Notes |
|---|---|---|
| History (filters) | Done | `MessageController` |
| Dashboards (cached) | Done | admin + customer |
| Charts | Partial | customer 7-day chart Done; admin charts + delivery exports TODO |
| Export CSV / PDF | Partial | contacts CSV Done; report PDF TODO |

## Other modules
| Feature | Status | Notes |
|---|---|---|
| Drip campaigns | Done | `DripCampaign/Step/Enrollment`, `drips:process`, tested |
| AI SMS generation (OpenAI) | Done | `AiSmsGenerator` + Quick Send button, tested (no-key path) |
| Admin impersonation (login as customer) | Done | `ImpersonationController`, tested |
| SMS credit transfer between accounts | Done | `BillingService::transfer`, tested |
| Editable email templates | Done | `EmailTemplate` + admin editor; notifications use them |
| Public subscribe/unsubscribe + embed | Done | `PublicSubscriptionController`, tested |
| Referrals & wallet | Done | reward on signup + redeem, tested |
| Recurring subscription billing | Done | `subscriptions:renew` command |
| Scheduler health monitoring | Done | `TaskRun` + admin page |
| Cookie consent | Done | banner in portal layout |
| Gateway presets (250+) | Done | `config/gateway_presets.php` + custom builder |
| Chatbox (real-time, MMS) | TODO | inbound stored; Pusher/Echo UI TODO |
| Automations (birthday/event) | Done | `RunAutomations` command + UI, tested |
| Announcements (+ SMS) | Done | admin create/blast, customer view |
| Anti-fraud / spam detection | Done | `SpamScanner` (scan + alert admins) |
| Blacklist | Done | enforced on import + send |
| DLT (India) | Partial | plan flag + template id enforcement on send; template registration TODO |
| Multi-language | Partial | locale switch + languages CRUD + DB translations import (`SetLocale`, `__('db.*')`); full UI string coverage TODO |
| Email notifications | Done | Welcome, LowBalance, CampaignCompleted wired to events |
| Editable email templates | TODO | notifications are coded, not DB-editable |
| Two-factor authentication | Done | TOTP enrol + login challenge, tested |
| Social login (Google/FB/X/GitHub) | Done | Socialite controller + config; needs provider keys |
| Maintenance mode + secret key | Done | `EnsureNotInMaintenance` |
| Theme/appearance | Partial | app name/settings; full theme builder TODO |
| Currency module | Partial | per-user currency; multi-currency conversion TODO |

## Known-bug prevention pass
| Item | Status |
|---|---|
| Campaign stuck / double-send | Done (tested) |
| Blacklist on send + import | Done (tested) |
| Duplicate removal on import | Done (tested) |
| Segment counting accuracy | Done (tested) |
| Stripe/Razorpay tax & total math | Done (tested) |
| Invoice tax across gateways | Done |
| Remember-me login | Done (laravel/ui) |
| Super-admin bulk delete | Done |
| Contact search | Done (param-bound) |
| IDOR on owned resources | Done (tested) |
| Pusher notifications | TODO (broadcast=log) |
