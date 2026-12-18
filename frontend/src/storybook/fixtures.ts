/**
 * Synthetic people and companies for stories, tests and screenshots (G14,
 * S02-S05). Never use real names or data.
 */
export const PEOPLE = [
  'Anna Schmidt',
  'Mehmet Yılmaz',
  'Zofia Kowalczyk',
  'Jonas Becker',
  'Lea Wagner',
  'Emre Demir',
] as const;
export const COMPANY = 'Muster Maschinenbau GmbH';
export const DEPARTMENTS = [
  { value: 'production', label: 'Produktion' },
  { value: 'logistics', label: 'Logistik' },
  { value: 'sales', label: 'Vertrieb' },
  { value: 'hr', label: 'Personal' },
  { value: 'it', label: 'IT' },
  { value: 'finance', label: 'Buchhaltung' },
] as const;
