# Demo Accounts

Seeded by `DatabaseSeeder` (run `php artisan migrate:fresh --seed` or `php artisan db:seed`).  
All accounts use the standard password: **`password`**.

---

## 1. System Administrator (PESO / LGU)
| Email | Name | Role | Access / Scope |
|---|---|---|---|
| `admin@pwd-e.local` | PWD-E Admin | Admin | Full platform access, PWD ID & business permit verifications, `/admin` dashboard |

---

## 2. Inclusive Candidates (PWD)
| Email | Name | Disability Category | Location | Focus / Credentials |
|---|---|---|---|---|
| `pagaroganjhonclein@gmail.com` | Jhon Clein Pagarogan | Motor / Physical | Zamboanga City (Ayala) | Software Engineer; Wheelchair Ramp, Restroom & Workstation needs |
| `maria.clara.santos@wmsu.edu.ph` | Maria Clara Santos | Physical / Motor | Zamboanga City (Tetuan) | WMSU Alumna, Frontend Dev; Voice input, Complete application history |
| `candidate1@pwd-e.local` | Maria Santos | Visual | Quezon City | Accessibility Tester; Screen reader & High-contrast display needs |
| `candidate2@pwd-e.local` | Jose Reyes | Mobility | Cebu City | Customer Support; Wheelchair ramp & accessible restroom needs |
| `candidate3@pwd-e.local` | Ana Cruz | Hearing | Davao City | FSL Interpreter; Filipino Sign Language & Live Captions needs |

---

## 3. Inclusive Employers & Companies
| Email | Company Name | Industry | Location | Seeded Postings |
|---|---|---|---|---|
| `employer@pwd-e.local` | Acme Accessibility PH Corp. | Information Technology & Accessibility | Makati City, Metro Manila | 10 accessible job postings |
| `employer2@pwd-e.local` | Inclusive Works Corp. | Business Process Outsourcing & Inclusion | Cebu City, Cebu | 10 accessible job postings |
| `contact@openpathdigital.ph` | OpenPath Digital | Digital Studio & Software | Remote · Philippines | 1 posting (Junior Frontend Developer) |
| `careers@innovatetech.ph` | InnovateTech Philippines Corp. | Information Technology | Taguig / Remote | 1 posting |
| `hr@zamboangamaritime.com` | Zamboanga Maritime Logistics Inc. | Logistics & Supply Chain | Zamboanga City | 1 posting |
| `contact@accessworks.ph` | AccessWorks Studio | Design & Accessibility | Hybrid · Zamboanga City | 1 posting |
| `careers@brightpathtech.ph` | BrightPath Business Solutions | Software & Consulting | Remote · Philippines | 2 postings |
| `jobs@kandolasolutions.ph` | Kandola Solutions | Digital Marketing & Web | Remote · Philippines | 1 posting |
| `careers@inclusivestyles.ph` | Inclusive Styles PH | Design & Fashion Tech | Hybrid · Zamboanga City | 1 posting |
| `hr@bayandigital.ph` | Bayan Digital Services | Business Process & Documentation | Remote | 1 posting |
| `recruitment@aegisfinancial.ph` | Aegis Financial Partners PH | Financial Services | Makati / Hybrid | 1 posting |
| `admin@mindanaocommunity.org` | Mindanao Community Foundation | Non-Profit & Community | Zamboanga City | 1 posting |
| `careers@techforward.ph` | TechForward Solutions PH | Cloud & Enterprise Solutions | Remote · Philippines | 1 posting |

---

## 4. Presentation Demo States (`PresentationDemoSeeder`)

### Verification Queue States
| Email | Name / Company | Role | Status / State | Verification Type |
|---|---|---|---|---|
| `demo.pending.candidate@pwd-e.local` | Liza Dela Cruz | Candidate | `pending` | `pwd_id` (`RR-2026-0001234`) |
| `demo.pending.medcert@pwd-e.local` | Marco Villanueva | Candidate | `pending` | `medical_certificate` |
| `demo.needsdocs@pwd-e.local` | Ana Reyes | Candidate | `pending` (`needs_more_docs`) | `pwd_id` |
| `demo.rejected@pwd-e.local` | Ramon Santos | Candidate | `rejected` | `pwd_id` |
| `demo.pending.employer@pwd-e.local` | Harbor Light Trading | Employer | `pending` | `business_permit` (`BP-2026-004512`) |

### Application Pipeline Candidates
Seven active candidate accounts (`demo.pipeline.<status>@pwd-e.local`) are seeded for each pipeline stage:
`applied`, `under_review`, `shortlisted`, `interview`, `offered`, `hired`, and `rejected`.

---

## Quick-Fill on Sign In
The `/login` screen includes a 1-click **Demo Accounts** selector that automatically fills the email and password (`password`) for rapid testing and live presentation walkthroughs.
