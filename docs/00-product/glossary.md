# Glossary (DE · EN · TR)

> One term = one meaning across UI, code and docs. Code uses the **code name**; the UI uses the German term (de) and the English term (en).

| Code name | Deutsch (UI) | English (UI) | Türkçe (explanation) | Meaning |
| --- | --- | --- | --- | --- |
| Tenant | Organisation / Mandant | Organisation | Kiracı / şirket hesabı | One customer company in the SaaS |
| Membership | Mitgliedschaft | Membership | Üyelik | Link between a user account and a tenant |
| Department | Abteilung | Department | Departman | Organisational unit |
| Team | Team | Team | Ekip | Group inside or across departments |
| Location | Standort | Location | Lokasyon / şube | Office, plant, branch |
| Queue | Warteschlange | Queue | Ticket kuyruğu | Service-desk route with explicit agent membership and access rules; it is not an organisational department or team |
| Ticket type | Anfrageart | Ticket type | Ticket türü | Request form and required fields, such as incident, service request or question |
| Category | Kategorie | Category | Kategori | Subject classification used to describe and report on a request |
| Customer organisation | Kundenorganisation | Customer organisation | Müşteri kuruluşu | External customer represented inside a tenant; it is not a Workplace tenant or employee group |
| Customer contact | Kundenkontakt | Customer contact | Müşteri kişisi | External person linked to a customer organisation and portal identity |
| Internal note | Interne Notiz | Internal note | İç not | Ticket message for authorised tenant staff only; never returned to a customer surface |
| Public reply | Öffentliche Antwort | Public reply | Müşteriye açık yanıt | Ticket message explicitly visible to its customer contact |
| Intake channel | Eingangskanal | Intake channel | Talep kanalı | Origin of a ticket, such as employee app, customer portal or e-mail; it grants no access |
| Announcement | Ankündigung | Announcement | Duyuru | Company news with audience and optional acknowledgement |
| Acknowledgement | Lesebestätigung | Acknowledgement | Okundu onayı | "I have read and understood" |
| Document | Dokument | Document | Doküman | File with versions and permissions |
| Knowledge page | Wissensseite | Knowledge page | Bilgi sayfası | Wiki-style page |
| AI assistant | KI-Assistent | AI assistant | Yapay zekâ asistanı | Permission-aware Q&A and drafting |
| Citation | Quelle | Source | Kaynak | Reference to the document behind an AI answer |
| Course | Kurs | Course | Kurs / eğitim | Learning unit with lessons |
| Safety instruction | Unterweisung | Safety briefing | Zorunlu iş güvenliği eğitimi | Recurring mandatory instruction with proof |
| Assessment / Exam | Prüfung / Quiz | Exam / Quiz | Sınav | Scored test |
| Qualification | Qualifikation / Nachweis | Qualification | Yeterlilik belgesi | Certificate with a validity date |
| Ticket | Ticket / Anfrage | Ticket | Destek talebi | Service request |
| SLA | Servicezeit (SLA) | SLA | Hizmet süresi taahhüdü | Response/resolution time target |
| Customer portal | Kundenportal | Customer portal | Müşteri portalı | External access for customers |
| Working time | Arbeitszeit | Working time | Çalışma süresi | Legal working-time record |
| Time booking | Zeitbuchung / Stunden buchen | Time booking | Saat kaydı (proje/ticket) | Hours booked to a project/ticket |
| Clock in / out | Kommen / Gehen (Stempeln) | Clock in / out | Giriş / çıkış | Start/end of working time |
| Absence | Abwesenheit | Absence | Devamsızlık / izin | Leave, sickness, other |
| Leave | Urlaub | Leave | Yıllık izin | Vacation |
| Attendance | Anwesenheit | Attendance | Mevcudiyet / yoklama | Present/away/remote status |
| Shift | Schicht | Shift | Vardiya | Planned working slot |
| Desk booking | Arbeitsplatzbuchung | Desk booking | Masa rezervasyonu | Reserve a desk |
| Room booking | Raumbuchung | Room booking | Toplantı odası rezervasyonu | Reserve a room |
| Visitor | Besucher | Visitor | Ziyaretçi | External guest |
| Employee record | Personalakte | Employee record | Personel dosyası | Restricted HR data |
| Onboarding / Offboarding | Onboarding / Offboarding | Onboarding / Offboarding | İşe alışma / ayrılış süreci | Lifecycle journeys |
| Job posting | Stellenanzeige | Job posting | İş ilanı | Careers |
| Application | Bewerbung | Application | Başvuru | Careers |
| Offer (sales) | Angebot | Quote | Teklif | Finance |
| Invoice | Rechnung | Invoice | Fatura | Finance |
| E-invoice | E-Rechnung (XRechnung / ZUGFeRD) | E-invoice | E-fatura | Structured invoice format |
| Expense | Auslage / Spesen | Expense | Masraf | Expense claim |
| Travel expenses | Reisekosten | Travel expenses | Seyahat masrafları | Expenses with German flat-rate rules |
| Whistleblowing | Hinweisgebersystem | Whistleblowing | İhbar kanalı | HinSchG reporting channel |
| Idea management | Ideenmanagement / Vorschlagswesen | Ideas | Öneri sistemi | Improvement suggestions |
| Kudos | Anerkennung | Kudos | Teşekkür / takdir | Recognition |
| Works council | Betriebsrat | Works council | İşçi temsilciliği | Employee representation (co-determination) |
| Personnel number | Personalnummer | Personnel number | Personel numarası | Employee number, unique per tenant; can be used as the login identifier |
| Identity provider (IdP) | Identitätsanbieter (SSO) | Identity provider | Kimlik sağlayıcı (SSO) | Workplace signs users in to other company apps (OIDC/SAML) |
| Connected app | Verbundene App | Connected app | Bağlı uygulama | An app (e.g. WordPress) that uses Workplace for login |
| App Launcher | App-Starter | App launcher | Uygulama başlatıcı | List of apps a user may open |
| Vault | Passwort-Tresor | Password vault | Şifre kasası | End-to-end encrypted store for company credentials |
| Collection | Sammlung | Collection | Koleksiyon | Group of vault items shared with users or groups |
| Vault passphrase | Tresor-Passphrase | Vault passphrase | Kasa parolası | Secret that unlocks the vault; never sent to the server |
| Recovery kit | Wiederherstellungs-Kit | Recovery kit | Kurtarma kiti | Printed tenant recovery key held by the owner |
| Audit log | Protokoll | Audit log | Denetim kaydı | Immutable record of sensitive actions |
| Entitlement | Modulfreischaltung | Module access | Modül yetkisi | Which modules a tenant has |
| Permission | Berechtigung | Permission | Yetki | `module.resource.action` |
| Role | Rolle | Role | Rol | Bundle of permissions |
| Role template | Rollenvorlage | Role template | Rol şablonu | Predefined permission bundle every tenant gets at creation (`owner`, `admin`, `employee`, `auditor`) |
| Active membership | Aktives Unternehmen | Active company | Aktif üyelik | The membership a session currently works in; the tenant switcher changes it |
| Break-glass | Support-Zugriff | Support access | Acil erişim | Time-limited, read-only operator access to one tenant, started with MFA, announced to the owners and audited |
| Outbox | — | — | Giden kutusu (olay tablosu) | Table that stores domain events in the same transaction as the change; `app:cron:tick` relays them to the queue |
| Hash chain | — | — | Hash zinciri | Audit entries linked by hashes per tenant, so a change is detectable (`app:audit:verify`) |
| Step gate | — | — | Adım kapısı (geçiş kontrolü) | Checkpoint before the next step |
| Master check | — | — | Ana kontrol | Cumulative regression check of all steps |
| Theme | Farbschema | Colour scheme | Renk şeması | Light, dark or high contrast, or the same as the device; set per device |
| Theme preset | Design | Design | Tasarım ön ayarı | A named set of neutral and accent colours (`calm-teal`, `graphite-indigo`, `warm-sage`); the tenant sets the default, each member may choose another |
| Tenant accent | Akzentfarbe | Accent colour | Şirket vurgu rengi | The tenant's brand colour for buttons, links and focus; accepted only when it meets the contrast rules |
| Density | Dichte | Density | Yoğunluk | Comfortable or compact spacing; a member preference |
| Context panel | Seitenbereich | Side panel | Bağlam paneli | The right panel of the shell for details, shortcuts and later the AI assistant; opened through the URL |
| Branding | Erscheinungsbild | Branding | Marka görünümü | Default design, accent colour and logo of a tenant |
