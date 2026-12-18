# PROJECT PROPOSAL

## DESIGN AND DEVELOPMENT OF AN ELECTRONIC DEVICE REPAIR AND SERVICE MANAGEMENT SYSTEM

---

**Case Study Organization:** `[ORGANIZATION NAME — TO BE CONFIRMED]`

**Submitted by:** `[STUDENT FULL NAME]`
**Registration Number:** `[REG. NO.]`
**Programme:** Bachelor of Science in Computer Science
**Department:** `[DEPARTMENT NAME]`, School of `[SCHOOL NAME]`
**Institution:** Technical University of Mombasa
**Supervisor:** `[SUPERVISOR NAME]`
**Date of Submission:** `[DATE]`

*A project proposal submitted in partial fulfilment of the requirements for the award of the degree of Bachelor of Science in Computer Science of the Technical University of Mombasa.*

---

> **Status of this document (read before editing)**
>
> - This is a **Stage 1 draft**. Every item shown as `[PLACEHOLDER]` or marked **(TO BE CONFIRMED)** must be replaced with real information gathered from the case study organization.
> - Descriptions of the current system in Sections 1.6 and 2.2 are **working assumptions** based on how small electronics repair shops commonly operate. They are labelled as such and **must be confirmed or corrected** after the fact-finding exercise. Nothing in this document reports an interview, observation or questionnaire result, because none has been carried out yet.
> - All features described for the new system are **proposed**. None has been implemented.
> - The university guideline photographs were not attached to this session. This draft follows the six-chapter structure as summarized in the project brief. Once the photographs are supplied, the draft will be checked against them line by line.

---

## DECLARATION

I, `[STUDENT FULL NAME]`, declare that this proposal is my original work and has not been presented for a degree or any other award in any other university.

Signature: ____________________  Date: ____________________

This proposal has been submitted for examination with my approval as the university supervisor.

`[SUPERVISOR NAME]`  Signature: ____________________  Date: ____________________

---

## ABSTRACT

Small and medium-sized electronics repair businesses in Kenya service large numbers of mobile phones, tablets, laptops and desktop computers. Many of them manage this work through paper job cards, receipt books, exercise-book registers, spreadsheets and WhatsApp messages. These records are not connected to one another, so it is difficult to trace a device through the workshop, know which technician is responsible for it, control spare-parts stock, and reconcile payments against completed jobs. The results include misplaced devices, disputes with customers, unrecorded part usage, lost revenue and slow responses to customer enquiries.

This project proposes the design and development of a web-based **Electronic Device Repair and Service Management System** for `[ORGANIZATION NAME]`. The system will handle customer registration, device intake, repair job creation and tracking through defined statuses, technician assignment, diagnosis records, spare-parts inventory with automatic stock deduction, quotations, invoicing, cash, bank and M-Pesa payment recording, printable receipts, and management reports. It will be built with HTML5, CSS3, JavaScript, native PHP (using PDO with prepared statements) and MySQL, and will run on the XAMPP stack. Role-based access control will separate the responsibilities of administrators, receptionists and technicians.

The project will follow a structured systems development life cycle covering fact-finding, analysis, design, implementation, testing and documentation, and will be reported under the university's six-chapter format.

---

## TABLE OF CONTENTS

- Declaration
- Abstract
- **Chapter 1: Introduction**
  - 1.1 Background of the Organization
  - 1.2 All Operations of the Organization
  - 1.3 Organizational Structure
  - 1.4 Area and Scope of the Project
  - 1.5 Objectives of the Project
  - 1.6 Current System
  - 1.7 Proposed Solution
- **Chapter 2: Analysis (Preliminary)**
  - 2.1 Fact-Finding Methods to Be Used
  - 2.2 Report of Findings (Template — pending fieldwork)
  - 2.3 Preliminary Feasibility Study (CBA)
  - 2.4 Preliminary Description of the Proposed System
  - 2.5 Preliminary Required System DFD (Context Diagram)
- **How the Project Will Satisfy Chapters 3–6**
- **Development Methodology**
- **Project Schedule**
- **Project Budget**
- **Risks and Mitigation**
- **References**
- **Appendix A: Information to Collect from the Organization**
- **Appendix B: Glossary**

---

# CHAPTER 1: INTRODUCTION

## 1.1 Background of the Organization

### 1.1.1 Overview

`[ORGANIZATION NAME]` is an electronics repair and service business located at `[BUILDING / STREET / AREA], [TOWN], [COUNTY]`, Kenya. It was established in `[YEAR]` by `[OWNER NAME / "a sole proprietor" / "partners"]` and is registered as a `[sole proprietorship / partnership / limited company]` under business registration number `[NUMBER — optional; include only with the owner's permission]`.

The business repairs and services:

- Mobile phones (smartphones and feature phones)
- Tablets
- Laptop computers
- Desktop computers

`[Add any other services the organization offers, e.g. sale of accessories, software installation, data recovery, screen protector fitting, phone unlocking. Confirm during the interview.]`

### 1.1.2 Mission, Aims and Objectives of the Organization

| Item | Content |
|---|---|
| Mission / Vision | `[Ask the owner. If none is written down, state that the business has no formal mission statement and describe its aims in their own words.]` |
| Aims | `[e.g. to offer reliable and affordable repairs — CONFIRM]` |
| Business objectives | `[e.g. reduce turnaround time, grow repeat customers — CONFIRM]` |

### 1.1.3 Size of the Organization

| Indicator | Value |
|---|---|
| Number of branches | `[ ]` |
| Total staff | `[ ]` |
| Technicians | `[ ]` |
| Front-desk / reception staff | `[ ]` |
| Average devices received per day | `[ ]` |
| Average devices received per month | `[ ]` |
| Proportion by device type (phones / tablets / laptops / desktops) | `[ ]` |
| Number of spare-part items normally kept in stock | `[ ]` |
| Operating hours | `[ ]` |

> **Why this matters:** these figures justify the need for computerization, help size the database, and support the economic feasibility argument in Section 2.3. Examiners usually ask, "How big is the organization and why does it need a system?"

## 1.2 All Operations of the Organization

The operations below are typical of electronics repair businesses. Each must be **confirmed, corrected or removed** after the interview and observation. Add any operation the organization performs that is not listed.

1. **Customer reception and enquiry handling.** Customers arrive (or call or send a WhatsApp message) with faulty devices or questions about repairs and prices.
2. **Device intake (booking-in).** The receptionist records the customer's details, the device type, brand, model, serial number/IMEI, the reported fault, the device's physical condition (scratches, cracked screen, missing screws) and accessories left with it (charger, SIM card, memory card, bag, case). A job card or receipt slip is issued.
3. **Diagnosis.** A technician examines the device to identify the actual fault and the parts and labour required.
4. **Quotation and customer approval.** The customer is told the estimated cost and expected completion time. Repair proceeds only after the customer agrees. A deposit may be taken.
5. **Spare-parts procurement and stock keeping.** Parts such as screens, batteries, charging ports, keyboards, hard drives/SSDs and RAM are kept in stock or bought from suppliers when needed.
6. **Repair.** The technician performs the repair, uses parts and tests the device.
7. **Quality check and completion.** The repaired device is tested and marked ready.
8. **Customer notification.** The customer is told that the device is ready, usually by phone call or SMS/WhatsApp.
9. **Payment.** The balance is paid in cash, by M-Pesa or by bank transfer, and a receipt is issued.
10. **Collection (release).** The device and accessories are handed back once the customer's identity and job card have been verified.
11. **Warranty and returns handling.** Devices returning with the same fault within a warranty period are re-examined. `[Confirm whether a warranty is offered, and for how long.]`
12. **Uncollected devices.** Devices left uncollected for long periods are followed up or disposed of according to shop policy. `[Confirm the policy.]`
13. **Record keeping and reporting.** The owner reviews daily takings, outstanding jobs and stock.
14. **Administration.** Staff management, supplier payments, rent, utilities, licences and tax compliance.

## 1.3 Organizational Structure

### 1.3.1 Departments / Functional Units and Their Operations

Small repair businesses often have functional roles rather than formal departments. Describe the structure **exactly as it exists**. The table is a template.

| Department / Unit | Head / Person responsible | Main operations |
|---|---|---|
| Management / Administration | `[Owner / Manager]` | Overall control, pricing, staff supervision, approving discounts, financial review, supplier relations |
| Front Office / Customer Service (Reception) | `[Receptionist]` | Receiving customers, booking devices in, issuing job cards, notifying customers, releasing devices, receiving payments |
| Technical / Repair Workshop | `[Lead technician]` | Diagnosis, repair, testing, requesting parts, recording repair work |
| Stores / Spare Parts | `[Person responsible — often the owner or lead technician]` | Receiving stock, issuing parts, re-ordering, stock counts |
| Finance / Accounts | `[Owner / Accountant / Cashier]` | Payments, receipts, daily cash-up, M-Pesa reconciliation, expenses |

### 1.3.2 Organizational Chart

The chart below is a **template** to be redrawn to match the real structure. Shaded nodes mark the units that the project will computerize.

```mermaid
flowchart TD
    OWN["Owner / Manager<br/>[NAME]"]
    OWN --> REC["Front Office / Reception<br/>[No. of staff]"]
    OWN --> TECH["Technical Workshop<br/>[No. of technicians]"]
    OWN --> STORE["Stores / Spare Parts"]
    OWN --> FIN["Finance / Accounts"]
    TECH --> PH["Phone & Tablet<br/>Technicians"]
    TECH --> PC["Laptop & Desktop<br/>Technicians"]

    classDef comp fill:#ffe08a,stroke:#b8860b,stroke-width:2px,color:#000;
    class REC,TECH,STORE,FIN comp;
```

*Figure 1.1: Organizational chart of `[ORGANIZATION NAME]`. The shaded units are the area to be computerized. (Template: redraw in draw.io or Microsoft Visio for the final report, using the actual structure.)*

### 1.3.3 Location of the Organization

- Physical address: `[Building, floor, shop number, street]`
- Town / County: `[ ]`
- Nearest landmark: `[ ]`
- Location sketch or map: `[Insert a simple location sketch or a Google Maps screenshot. Get the owner's permission first.]`

### 1.3.4 Department to Be Computerized

The project targets the **repair service operations**: the Front Office (Reception), the Technical Workshop, Stores (Spare Parts) and the **repair-related** part of Finance (quotations, invoices, payments and receipts). These units are highlighted in Figure 1.1. General accounting such as payroll, rent, supplier ledgers and tax returns is outside the scope (see Section 1.4).

## 1.4 Area and Scope of the Project

### 1.4.1 Area of Computerization

The system will computerize the full repair life cycle, from the moment a customer brings in a device to the moment the device is collected and paid for.

### 1.4.2 In Scope

| # | Module | Extent of computerization |
|---|---|---|
| 1 | Authentication & User Management | Secure login/logout, roles (Administrator, Receptionist, Technician), password hashing, session management, account activation/deactivation |
| 2 | Customer Management | Register, edit, search and view customers; view each customer's repair history |
| 3 | Device Management | Register phones, tablets, laptops and desktops with brand, model, serial number/IMEI, reported fault, physical condition and accessories received |
| 4 | Repair Job Management | Create jobs with unique reference numbers (e.g. `RJ-2027-00001`), record diagnoses, assign technicians, record estimated costs, notes and estimated completion dates |
| 5 | Repair Tracking | Nine statuses: Received, Under Diagnosis, Awaiting Customer Approval, Awaiting Spare Parts, In Repair, Completed, Ready for Collection, Collected, Cancelled. Every status change is stored with the user and time |
| 6 | Spare Parts & Inventory | Register parts, record stock additions, deduct parts used on jobs automatically, show parts used per job, low-stock alerts |
| 7 | Quotations & Payments | Quotations, recorded customer approval, invoices, deposits and partial payments, outstanding balances, cash/bank/M-Pesa payments (manually recorded M-Pesa transaction codes), printable receipts |
| 8 | Reports & Dashboard | Summary statistics; repair, inventory, customer and financial reports |

### 1.4.3 Out of Scope (Limits)

- Live M-Pesa integration (Safaricom Daraja API STK Push / C2B). Payments will be recorded manually, and live integration is listed as a future improvement.
- Automatic SMS or email notifications (future improvement).
- A customer self-service portal or mobile app.
- Payroll, general ledger, supplier accounts payable and tax filing.
- Direct KRA eTIMS invoice transmission.
- Multi-branch operation (the design will not prevent it later).
- Sale of retail accessories as a point-of-sale system, unless the organization confirms it as core. `[Decide after the interview.]`

### 1.4.4 Users of the System

| Role | Main responsibilities in the system |
|---|---|
| Administrator (Owner/Manager) | Manage users and roles, set prices and parts, view all reports, approve cancellations/discounts, back up data |
| Receptionist | Register customers and devices, create jobs, record approvals, take payments, print receipts, release devices |
| Technician | View assigned jobs, record diagnoses and repair notes, request and record parts used, update job status |

## 1.5 Objectives of the Project

### 1.5.1 General Objective

To design and develop a secure, web-based Electronic Device Repair and Service Management System that computerizes customer registration, device intake, repair tracking, spare-parts inventory, quotations, payments and reporting for `[ORGANIZATION NAME]`.

### 1.5.2 Specific Objectives

Each objective is specific and measurable, so that Chapter 5 (Achievements) can state clearly whether it was met.

1. **Analysis.** To study the organization's current repair management process using interviews, observation, questionnaires and document review, and to document it with a current-system Data Flow Diagram and a list of identified problems, by `[DATE]`.
2. **Design.** To design a relational MySQL database normalized to Third Normal Form (3NF), supported by an Entity Relationship Diagram and a complete data dictionary, together with input, output, process, control and test designs, by `[DATE]`.
3. **Customer and device records.** To develop modules that register customers and their devices and that retrieve any customer's full repair history by name, phone number or job reference in a single search.
4. **Repair tracking.** To develop a repair job module that gives every job a unique reference number, tracks it through the nine defined statuses, and keeps a time-stamped history of every status change with the user responsible.
5. **Inventory.** To develop a spare-parts module that automatically reduces stock when a part is recorded against a repair job and flags every part whose quantity falls to or below its re-order level.
6. **Billing.** To develop a quotations and payments module that produces quotations and invoices, records deposits and partial payments by cash, bank transfer and M-Pesa, calculates outstanding balances automatically, and prints receipts.
7. **Reporting.** To develop a dashboard and at least four report categories (repair, inventory, customer and financial), filterable by date range.
8. **Security.** To implement role-based access control for three user roles, password hashing, prepared SQL statements, CSRF protection, output escaping and secure session handling.
9. **Testing.** To test the system using documented test cases with both valid and invalid data for every module, and to record the actual results.
10. **Documentation.** To produce a user guide and full project documentation following the university's six-chapter structure.

## 1.6 Current System

> ⚠️ **Working assumptions.** The description, DFD and problems below describe how repair shops commonly work without a computerized system. They are hypotheses that the fact-finding in Chapter 2 is designed to test. Before the final report, **every statement must be confirmed, corrected or removed**, and the description rewritten in the past tense as findings.

### 1.6.1 Description of the Current System (Data Processing)

| Stage | Data captured | Medium (assumed) | Stored in | Processed by |
|---|---|---|---|---|
| Intake | Customer name and phone, device, fault, accessories | Carbon-copy job card / receipt book | Job card book, physical tag on device | Receptionist |
| Diagnosis | Actual fault, parts needed | Written on the job card or verbal | Job card / technician's notebook | Technician |
| Quotation | Cost estimate | Verbal / phone call / WhatsApp | Not formally stored | Receptionist / Owner |
| Parts | Parts used / bought | Verbal; sometimes a stock book | Stock exercise book (if any) | Technician / Owner |
| Payment | Amount, method | Receipt book; M-Pesa SMS on shop phone | Receipt book, phone messages | Receptionist / Owner |
| Collection | Device released | Customer's job card copy | Job card marked "collected" | Receptionist |
| Reporting | Daily takings, pending jobs | Manual totals | Cash book | Owner |

`[Replace this table with what you actually find. Photograph sample job cards, receipts and stock books with permission, and blank out customer personal data, for the appendix.]`

### 1.6.2 Current System Data Flow Diagram (Provisional)

Notation: rectangles = external entities, rounded boxes = processes, open-ended boxes = data stores (Gane & Sarson style). The final diagram will be redrawn in draw.io/Visio using standard symbols.

```mermaid
flowchart LR
    C[Customer]
    S[Supplier]
    O[Owner / Manager]

    P1(["1.0<br/>Receive device &<br/>write job card"])
    P2(["2.0<br/>Diagnose &<br/>repair device"])
    P3(["3.0<br/>Quote & obtain<br/>approval (verbal)"])
    P4(["4.0<br/>Obtain spare<br/>parts"])
    P5(["5.0<br/>Receive payment &<br/>issue receipt"])
    P6(["6.0<br/>Release device"])
    P7(["7.0<br/>Compile daily<br/>totals"])

    D1[("D1 | Job card book")]
    D2[("D2 | Stock book")]
    D3[("D3 | Receipt book")]
    D4[("D4 | Shop phone M-Pesa SMS")]

    C -- "device, fault, details" --> P1
    P1 -- "job card copy" --> C
    P1 -- "job card" --> D1
    D1 -- "job card + device" --> P2
    P2 -- "diagnosis & cost" --> P3
    P3 -- "quotation" --> C
    C -- "approval" --> P3
    P3 -- "approved job" --> P2
    P2 -- "parts request" --> P4
    P4 -- "order" --> S
    S -- "parts, supplier invoice" --> P4
    P4 -- "stock entry" --> D2
    P4 -- "parts" --> P2
    P2 -- "repaired device, notes" --> D1
    C -- "payment" --> P5
    P5 -- "receipt" --> C
    P5 -- "receipt copy" --> D3
    P5 -- "M-Pesa message" --> D4
    C -- "job card copy" --> P6
    D1 -- "job details" --> P6
    P6 -- "device & accessories" --> C
    D3 -- "receipts" --> P7
    D4 -- "M-Pesa records" --> P7
    P7 -- "daily summary" --> O
```

*Figure 1.2: Provisional DFD of the current system (to be validated).*

### 1.6.3 Problems and Shortcomings of the Current System (Anticipated)

The problems below are expected in a paper-based repair shop. Keep only those your fieldwork confirms, and support each one with evidence (an interview quote, an observation or a document sample).

| # | Problem | Explanation | Effect on the business |
|---|---|---|---|
| P1 | Slow retrieval of records | Finding a job means flipping through job card books | Long waits; customers left at the counter |
| P2 | Lost or damaged job cards | Paper cards tear, fade or get misplaced | Disputes about which device or accessories belong to whom; devices without owners |
| P3 | No visibility of repair progress | Status lives in the technician's head | Repeated "Is my phone ready?" calls; owner cannot supervise the workload |
| P4 | Unclear technician accountability | No record of who worked on which device | Hard to resolve warranty returns or complaints; hard to evaluate staff |
| P5 | Poor spare-parts control | Parts used are not recorded against jobs | Stock losses, unknown parts cost per job, sudden stock-outs |
| P6 | No re-order alerts | Stock levels not monitored | Delays while waiting for parts that should have been in stock |
| P7 | Unrecorded or verbal quotations | Approvals not written down | Disputes over price when the customer collects |
| P8 | Weak tracking of deposits and balances | Partial payments recorded inconsistently | Uncollected balances; revenue leakage |
| P9 | M-Pesa payments not reconciled to jobs | Payments sit in phone SMS messages | Hard to prove payment; possible fraud |
| P10 | Slow, error-prone reporting | Manual totalling of receipts | Owner lacks timely figures for decisions |
| P11 | No customer history | Past repairs not linked to customers | Repeat-fault and warranty cases cannot be verified |
| P12 | Data security and privacy | Paper records can be read by anyone at the counter | Risk under the Data Protection Act, 2019 |
| P13 | Uncollected devices not monitored | No ageing list of ready devices | Shelf congestion, unpaid balances |

## 1.7 Proposed Solution

A centralized, web-based system running on the shop's local network (XAMPP on a desktop PC, accessible from other devices on the LAN through a browser) will replace the paper records. The table maps each anticipated problem to the proposed feature that addresses it.

| Problem | Proposed solution |
|---|---|
| P1 Slow retrieval | Searchable customer, device and job records (search by name, phone, IMEI/serial, job reference) with filtering and pagination |
| P2 Lost job cards | Digital job records with a unique reference; printable job card/intake slip listing device condition and accessories |
| P3 No progress visibility | Nine-status tracking with time-stamped status history; dashboard counts per status |
| P4 Technician accountability | Technician assignment per job; every diagnosis, note, status change and part use recorded with user ID and time |
| P5 Parts control | Parts recorded against jobs; automatic stock deduction inside a database transaction; inventory transaction log |
| P6 No re-order alerts | Re-order level per part; low-stock list on the dashboard |
| P7 Verbal quotations | Formal quotations with recorded approval (date, approving method, staff member) |
| P8 Deposits and balances | Invoices with automatic balance calculation from all payments recorded |
| P9 M-Pesa reconciliation | Each payment record stores the method and the M-Pesa or bank reference code, linked to the invoice and job |
| P10 Slow reporting | Instant dashboard and date-filtered reports |
| P11 No customer history | Customer profile listing all devices and past jobs |
| P12 Security and privacy | Authentication, role-based access, hashed passwords, CSRF protection, audit trail, regular backups |
| P13 Uncollected devices | "Ready for Collection" list showing number of days waiting |

**Why a web-based system on the local network?** A browser-based system needs no installation on each workstation. It can be used from a PC at reception and a laptop in the workshop at the same time, it uses free and widely taught technologies (PHP and MySQL), and it can later be moved to an online host without being rewritten.

---

# CHAPTER 2: ANALYSIS (PRELIMINARY)

> This chapter in the proposal sets out **how** the analysis will be done. The completed Chapter 2, with the actual findings, will be written in Stage 2 after the fieldwork.

## 2.1 Fact-Finding Methods to Be Used

| Method | Who / What | Purpose | Instrument (prepared in Stage 2) |
|---|---|---|---|
| **Interviews** | Owner/Manager; receptionist(s); lead technician; person in charge of stock | Understand operations, policies, problems and requirements from each role | Structured interview guide for each role |
| **Observation** | Intake at the counter, workshop repair activity, payment and collection, stock issue | See the real workflow, time taken, documents used and bottlenecks | Observation checklist with timing sheet |
| **Questionnaires** | All staff; optionally a sample of customers (with the owner's consent) | Collect consistent views on problems and the desired features | Staff questionnaire; short customer questionnaire |
| **Document review** | Job cards, receipt books, stock books, supplier invoices, price lists, M-Pesa statements (anonymized) | Identify the data items currently captured, which become database fields | Document review checklist |

**Ethics and consent:** obtain the owner's written permission before fieldwork, explain the academic purpose, keep respondents anonymous where they request it, and blank out customer names, phone numbers and IMEIs in any copied documents (Data Protection Act, 2019). `[Check whether your department requires an introduction letter from the university.]`

**Record for each method (needed for the final Chapter 2):**
- Interviews: name/position of each interviewee, their responsibilities, date, duration and a summary of answers.
- Observation: activities observed, people involved, date/time and what was noted.
- Questionnaires: number distributed, number returned, the questionnaire itself (appendix) and a summary of responses.
- Document review: list of documents examined and the data items each contains.

## 2.2 Report of Findings — Template (Pending Fieldwork)

To be completed after fieldwork under these headings:

1. **How data flows:** from customer to reception to workshop to stores to finance and back to the customer.
2. **How data is stored:** the physical records, where they are kept, who has access and for how long.
3. **How data is processed:** calculations (totals, balances), checks (identity at collection) and reports.
4. **Confirmed problems:** each with evidence.
5. **User requirements:** functional and non-functional requirements gathered from respondents.

## 2.3 Preliminary Feasibility Study (Cost-Benefit Analysis)

### 2.3.1 Economic Feasibility

**Estimated costs (indicative; confirm actual local prices before the final report):**

| Item | Estimated cost (KES) | Note |
|---|---|---|
| Development software (XAMPP, VS Code, draw.io, Git) | 0 | Free / open source |
| Desktop/laptop computer | `[0 if existing / estimate]` | Most shops already own one; confirm |
| Thermal or A4 printer for receipts | `[estimate]` | Confirm whether one exists |
| UPS / power backup | `[estimate]` | Protects against data loss during outages |
| External drive / flash disk for backups | `[estimate]` | |
| Internet (fieldwork and research) | `[estimate]` | |
| Printing and binding of documentation | `[estimate]` | |
| Training (staff time) | `[estimate]` | |
| **Total** | `[ ]` | |

**Expected benefits:**
- *Tangible:* reduced stock losses through parts tracking; recovery of uncollected balances; less time spent searching records and compiling reports; fewer lost or disputed devices.
- *Intangible:* better customer trust and satisfaction, professional receipts and quotations, better decision-making, staff accountability.

**Cost-benefit approach:** after fieldwork, estimate monthly losses or time costs from the confirmed problems (for example, the value of unaccounted parts per month, or staff hours spent searching), and compare them with the one-off and running costs to give a simple payback period. `[Use only figures supplied by the organization.]`

### 2.3.2 Technical Feasibility

- Technologies (HTML5, CSS3, JavaScript, PHP 8.x, MySQL/MariaDB through XAMPP) are free, mature, well documented and taught in the programme.
- The system runs on an ordinary desktop or laptop computer. Other devices connect through a browser on the local network.
- The developer has the required skills, or will acquire them during the project. `[State your own competence honestly.]`
- To be confirmed at the organization: available computers, operating system, power reliability and network/Wi-Fi.

### 2.3.3 Operational / Social Feasibility

- Staff already use smartphones and M-Pesa, which suggests basic digital literacy. `[Confirm with the questionnaire.]`
- The interface will mirror the familiar job card fields to ease adoption.
- Risks: resistance to change, or fear of monitoring among technicians. Mitigation: involve staff in requirements gathering, train them, and present the audit trail as protection against unfair blame.
- Customers benefit from faster service and printed records.

### 2.3.4 Legal Feasibility

- **Data Protection Act, 2019 (Kenya):** the system stores personal data (names, phone numbers, ID numbers if captured). It will collect only necessary data, restrict access by role, protect stored data and support correction. Depending on its turnover and size, the organization may need to register with the Office of the Data Protection Commissioner (ODPC). `[Advise the owner to verify their obligations.]`
- **Consumer Protection Act, 2012:** written quotations and records of approval help show fair dealing.
- **Tax records:** the system keeps records of invoices and payments. It does not replace KRA eTIMS invoicing, which remains the business's responsibility.
- **Software licensing:** all tools used are free or open-source and properly licensed for this use.

### 2.3.5 Schedule Feasibility

The project can be completed within the academic timeline shown in the Project Schedule section, with a buffer for fieldwork delays.

### 2.3.6 Feasibility Conclusion (Provisional)

On current assumptions the project appears economically, technically, operationally, legally and schedule feasible. This conclusion will be confirmed or revised with real data in Stage 2.

## 2.4 Preliminary Description of the Proposed System

### 2.4.1 Personnel Involved

Administrator (Owner/Manager), Receptionist, Technician; Customer and Supplier as external entities.

### 2.4.2 Proposed Flow of Data

1. **Login:** the user signs in, and the system loads a menu based on the user's role.
2. **Customer & device intake:** the receptionist searches for the customer by phone number and registers them if they are new. The device is registered with category, brand, model, serial/IMEI, fault, condition and accessories.
3. **Job creation:** the system creates a repair job with a unique reference, sets the status to *Received*, records the first entry in the status history and prints an intake slip for the customer.
4. **Assignment & diagnosis:** the administrator or receptionist assigns a technician. The technician sets *Under Diagnosis*, records the diagnosis and estimated parts/labour.
5. **Quotation:** a quotation is generated from the diagnosis, and the status becomes *Awaiting Customer Approval*. The customer's approval or rejection is recorded. Rejection leads to *Cancelled* (a diagnosis fee may apply — `[confirm policy]`).
6. **Parts:** if stock is insufficient, the job moves to *Awaiting Spare Parts*. When stock arrives it is recorded as an inventory transaction (stock in).
7. **Repair:** status *In Repair*. Each part used is recorded against the job, and stock is reduced automatically (stock out) in the same database transaction.
8. **Completion:** status *Completed*, then *Ready for Collection*. An invoice is generated from labour plus parts.
9. **Payment:** deposits and part or full payments are recorded with method and reference. The balance is recalculated and a receipt is printed.
10. **Collection:** with a zero balance (or an administrator override), the device is released and the status set to *Collected*.
11. **Reporting:** the dashboard and reports read from all of the above.

## 2.5 Preliminary Required System DFD — Context Diagram (Level 0 context)

```mermaid
flowchart LR
    C[Customer]
    R[Receptionist]
    T[Technician]
    A[Administrator]
    S[Supplier]
    SYS(["0.0<br/>Electronic Device Repair &<br/>Service Management System"])

    C -- "personal details, device, fault, approval, payment" --> SYS
    SYS -- "intake slip, quotation, invoice, receipt, repaired device status" --> C
    R -- "customer/device data, job data, payments, collection" --> SYS
    SYS -- "job lists, search results, printed documents" --> R
    T -- "diagnosis, repair notes, parts used, status updates" --> SYS
    SYS -- "assigned jobs, part availability" --> T
    A -- "users, parts, prices, approvals, report requests" --> SYS
    SYS -- "dashboard, reports, low-stock alerts" --> A
    S -- "supplied parts details (stock in)" --> SYS
    SYS -- "re-order list" --> S
```

*Figure 2.1: Context diagram of the proposed system.* The Level 0 and Level 1 DFDs (processes 1.0–8.0 matching the eight modules, with data stores D1 Users, D2 Customers, D3 Devices, D4 Repair Jobs, D5 Status History, D6 Spare Parts, D7 Inventory Transactions, D8 Quotations/Invoices, D9 Payments) will be produced in Stage 2.

---

# HOW THE PROJECT WILL SATISFY CHAPTERS 3–6

| Chapter | Section | Planned deliverable |
|---|---|---|
| **3 Systems Design** | 3.1 Objectives of the design | Design goals: correctness, security, usability, maintainability, performance |
| | 3.2 Nature of the new system | Web-based, three-tier (presentation: HTML/CSS/JS; logic: PHP; data: MySQL), multi-user over LAN |
| | 3.3 File design | ERD; normalization from unnormalized form (job card) through 1NF, 2NF and 3NF; data dictionary (field, type, width, key, null, description); InnoDB storage, indexed and direct access via primary/foreign keys |
| | 3.4 Input design | Layouts for login, customer, device intake, job, diagnosis, part, stock-in, quotation and payment forms |
| | 3.5 Output design | Intake slip, quotation, invoice, receipt, dashboard, reports |
| | 3.6 Process design | Flowcharts/pseudocode for job creation, status change, part deduction, payment and balance, collection |
| | 3.7 Controls design | Validation, access control, audit trail, transactions, backups |
| | 3.8 Test design | Test plan with valid and invalid data and expected results (actual results added after testing) |
| | 3.9 Program design | Module structure chart / HIPO chart and folder structure |
| **4 Implementation** | 4.1 Hardware & software | Minimum and recommended specifications |
| | 4.2 User training | Role-based training plan |
| | 4.3 Changeover | Comparison of direct, parallel, phased and pilot changeover; recommendation (likely parallel for a short period, then direct). `[To be justified with findings]` |
| | 4.4 System security | Measures actually implemented |
| | 4.5 User guide | Step-by-step guide with real screenshots |
| **5 Conclusion** | 5.1–5.4 | Honest evaluation against objectives 1–10 in Section 1.5.2, limitations, future improvements (Daraja M-Pesa API, SMS notifications, customer portal, multi-branch, barcode/QR labels, eTIMS) |
| **6 Appendices** | 1–7 | Sample documents, program listings, design tools, test data and results, data dictionary, bibliography, index |

**Provisional database entities** (to be refined in Stage 3): `roles`, `users`, `customers`, `device_categories`, `brands` (optional, for normalization), `devices`, `repair_jobs`, `repair_diagnostics`, `repair_statuses`, `repair_status_history`, `technicians` (or technician details on `users`), `spare_parts`, `suppliers` (optional), `inventory_transactions`, `repair_parts`, `quotations`, `quotation_items`, `invoices`, `payments`, `payment_methods`, `audit_log`.

---

# DEVELOPMENT METHODOLOGY

The project will use the **Waterfall model with iterative feedback** (sometimes called the iterative waterfall). It follows the sequential phases the university's chapter structure requires (analysis, design, implementation, testing, documentation), but allows returning to an earlier phase when a later one exposes a problem. Implementation itself will be **incremental**: one module at a time, each tested before the next begins, in this order:

1. Development environment → 2. Database → 3. Authentication → 4. Customers → 5. Devices → 6. Repair jobs → 7. Technicians → 8. Inventory → 9. Quotations & payments → 10. Reports & dashboard.

**Justification (for defence):** the requirements are reasonably stable and well understood (a repair shop's workflow), the documentation is phase-based, and a single developer benefits from a clear sequence. Incremental building lowers risk because a working core (login, customers, jobs) exists early.

---

# PROJECT SCHEDULE

Replace the week numbers with actual semester dates.

| Phase | Activities | Weeks |
|---|---|---|
| Stage 1 | Proposal writing and approval | 1–2 |
| Stage 2 | Fact-finding, analysis, DFDs, feasibility | 3–5 |
| Stage 3 | Design: ERD, normalization, data dictionary, input/output/process designs | 6–8 |
| Stage 4 | Implementation (10 modules) | 9–14 |
| Stage 5 | Testing and corrections | 15–16 |
| Stage 6 | Final documentation, user guide, presentation | 17–18 |

```mermaid
gantt
    title Project Schedule (relative weeks — replace with semester dates)
    dateFormat  YYYY-MM-DD
    axisFormat  W%W
    section Proposal
    Stage 1 Proposal           :s1, 2027-01-04, 14d
    section Analysis
    Stage 2 Fact-finding & analysis :s2, after s1, 21d
    section Design
    Stage 3 System design      :s3, after s2, 21d
    section Implementation
    Stage 4 Coding modules     :s4, after s3, 42d
    section Testing
    Stage 5 Testing            :s5, after s4, 14d
    section Documentation
    Stage 6 Final report       :s6, after s5, 14d
```

*(The 2027 dates in the chart are placeholders that only fix the bar lengths.)*

---

# PROJECT BUDGET (STUDENT COSTS)

| Item | Estimated cost (KES) |
|---|---|
| Internet / data bundles | `[ ]` |
| Transport for fieldwork | `[ ]` |
| Printing of questionnaires | `[ ]` |
| Printing and binding of proposal and final report | `[ ]` |
| Flash disk for backups | `[ ]` |
| Contingency (≈10%) | `[ ]` |
| **Total** | `[ ]` |

---

# RISKS AND MITIGATION

| Risk | Mitigation |
|---|---|
| Organization withdraws or limits access | Get written consent early; identify a backup repair shop |
| Delays in fieldwork | Prepare instruments in advance; schedule visits during quieter hours |
| Scope creep | Hold to the in-scope list in Section 1.4.2; record extra requests as future improvements |
| Data loss during development | Git version control, plus regular database exports and off-machine backups |
| Technical difficulties | Build incrementally; test each module; consult the supervisor early |

---

# REFERENCES

*(APA 7th edition. Check the style your department requires.)*

- Connolly, T., & Begg, C. (2015). *Database systems: A practical approach to design, implementation, and management* (6th ed.). Pearson.
- Kendall, K. E., & Kendall, J. E. (2019). *Systems analysis and design* (10th ed.). Pearson.
- Pressman, R. S., & Maxim, B. R. (2020). *Software engineering: A practitioner's approach* (9th ed.). McGraw-Hill Education.
- Sommerville, I. (2016). *Software engineering* (10th ed.). Pearson.
- Republic of Kenya. (2019). *The Data Protection Act, No. 24 of 2019*. Kenya Law.
- Republic of Kenya. (2012). *The Consumer Protection Act, No. 46 of 2012*. Kenya Law.
- OWASP Foundation. (2021). *OWASP Top 10: 2021*. https://owasp.org/Top10/
- The PHP Group. (n.d.). *PHP manual: PDO*. https://www.php.net/manual/en/book.pdo.php
- Oracle Corporation. (n.d.). *MySQL 8.0 reference manual*. https://dev.mysql.com/doc/refman/8.0/en/

---

# APPENDIX A: INFORMATION TO COLLECT FROM THE ORGANIZATION

Bring this checklist to your first visit.

### A1. Organization profile (Sections 1.1, 1.3)
- [ ] Official business name and permission to use it in the report (or an agreed pseudonym)
- [ ] Physical location, landmark, and a sketch map/photo
- [ ] Year established; ownership type
- [ ] Mission/vision/aims (or confirmation that none is written down)
- [ ] Number of staff per role; number of branches
- [ ] Organizational structure: who reports to whom
- [ ] Services offered and device types handled; any non-repair services (accessory sales, etc.)
- [ ] Operating hours

### A2. Volumes (Sections 1.1.3, 2.3)
- [ ] Average devices received per day/week/month, and the split by device type
- [ ] Average turnaround time per device type
- [ ] Number of spare-part item types stocked; main suppliers (types, not necessarily names)
- [ ] Typical price range of common repairs (for realistic test data)

### A3. Current processes (Sections 1.2, 1.6, 2.2)
- [ ] How devices are booked in; sample (blank) job card / intake form
- [ ] How devices are labelled/tagged and stored
- [ ] How technicians are assigned work
- [ ] How quotations are given and approvals obtained
- [ ] Deposit policy; diagnosis fee policy; cancellation policy
- [ ] How parts are bought, recorded and issued; sample stock book page
- [ ] Payment methods accepted; how M-Pesa payments are verified (till/paybill vs personal number)
- [ ] Receipt book sample; how daily totals are reconciled
- [ ] How customers are notified that a device is ready
- [ ] Warranty period and returns handling
- [ ] Policy on uncollected devices
- [ ] Reports the owner currently prepares or would like

### A4. Problems and requirements (Sections 1.6.3, 2.2)
- [ ] Problems as experienced by each role, with examples (e.g. "lost a job card last month")
- [ ] Features each role wants
- [ ] Concerns about a computerized system

### A5. Technical environment (Sections 2.3.2, 4.1)
- [ ] Existing computers (specs, OS), printers, network/Wi-Fi
- [ ] Power reliability; UPS available?
- [ ] Staff computer literacy

### A6. Legal / ethical
- [ ] Written permission to conduct the study and use documents
- [ ] Agreement on anonymizing customer data
- [ ] University introduction letter (if required)

### A7. From you (the student)
- [ ] The two university guideline photographs, so this proposal can be checked against them
- [ ] Department and school names, supervisor's name, submission date
- [ ] Your department's preferred referencing style and any formatting rules (font, spacing, margins)

---

# APPENDIX B: GLOSSARY

| Term | Meaning |
|---|---|
| CSRF | Cross-Site Request Forgery: an attack that tricks a logged-in user's browser into submitting a request they did not intend. Prevented with secret per-session tokens on forms |
| DFD | Data Flow Diagram: shows how data moves between external entities, processes and data stores |
| ERD | Entity Relationship Diagram: shows database entities and the relationships between them |
| IMEI | International Mobile Equipment Identity: a unique 15-digit number identifying a mobile phone |
| PDO | PHP Data Objects: PHP's database access layer, which supports prepared statements |
| Prepared statement | An SQL query sent with placeholders, with the data sent separately, which prevents SQL injection |
| 3NF | Third Normal Form: a database design state with no repeating groups, no partial dependencies and no transitive dependencies |
| RBAC | Role-Based Access Control: permissions granted according to a user's role |
| XAMPP | A free package bundling the Apache web server, MySQL/MariaDB, PHP and phpMyAdmin |
