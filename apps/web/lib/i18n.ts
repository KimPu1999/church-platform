export const translations = {
  en: { welcome: 'A place to belong, believe, and become.', visit: 'Plan your visit', dashboard: 'Dashboard', members: 'Members' },
  my: { welcome: 'ပိုင်ဆိုင်ရာ၊ ယုံကြည်ရာနှင့် တိုးတက်ရာနေရာ။', visit: 'လာရောက်ရန် စီစဉ်ပါ', dashboard: 'ဒက်ရှ်ဘုတ်', members: 'အသင်းသားများ' },
} as const;
export type Locale = keyof typeof translations;
