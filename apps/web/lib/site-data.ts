export type Locale = 'en' | 'my';

export const copy = {
  en: { home: 'Home', about: 'About', leadership: 'Leadership', announcements: 'Announcements', events: 'Events', fellowships: 'Fellowships', gallery: 'Gallery', sermons: 'Sermons', contact: 'Contact', giving: 'Giving', prayer: 'Prayer request', login: 'Member login', learnMore: 'Learn more', viewAll: 'View all', readMore: 'Read more', visit: 'Plan your visit', demo: 'Demo content' },
  my: { home: 'ပင်မစာမျက်နှာ', about: 'အသင်းတော်အကြောင်း', leadership: 'ခေါင်းဆောင်များ', announcements: 'ကြေညာချက်များ', events: 'ပွဲများ', fellowships: 'မိတ်သဟာယများ', gallery: 'ဓာတ်ပုံပြခန်း', sermons: 'တရားဒေသနာများ', contact: 'ဆက်သွယ်ရန်', giving: 'လှူဒါန်းရန်', prayer: 'ဆုတောင်းမေတ္တာ', login: 'အသင်းသားဝင်ရန်', learnMore: 'ပိုမိုလေ့လာရန်', viewAll: 'အားလုံးကြည့်ရန်', readMore: 'ဆက်လက်ဖတ်ရှုရန်', visit: 'လာရောက်ရန်စီစဉ်ပါ', demo: 'နမူနာအကြောင်းအရာ' },
} as const;

export const announcements = [
  { slug: 'welcome-to-grace-community', title: 'Welcome to Grace Community', myTitle: 'Grace Community သို့ ကြိုဆိုပါသည်', category: 'Church life', date: '2026-12-20', excerpt: 'Our church family is glad you are here. Find a place to belong and grow with us.', body: 'Grace Community Church is a place where every generation can find friendship, faith, and a meaningful way to serve. We would love to welcome you this Sunday.', image: 'https://images.unsplash.com/photo-1438032005730-c779502df39b?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'christmas-service-2026', title: 'Christmas Service 2026', myTitle: '၂၀၂၆ ခရစ္စမတ်ဝတ်ပြုခြင်း', category: 'Worship', date: '2026-12-14', excerpt: 'Join us as we celebrate the hope and joy of Christmas together.', body: 'Bring your family and friends for a special evening of music, story, and worship as we celebrate the birth of Jesus.', image: 'https://images.unsplash.com/photo-1512389142860-9c449e58a543?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'new-year-prayer-week', title: 'New Year Prayer Week', myTitle: 'နှစ်သစ်ဆုတောင်းခြင်းအပတ်', category: 'Prayer', date: '2026-12-07', excerpt: 'Start the year with seven evenings of prayer, reflection, and hope.', body: 'Our annual prayer week begins on January 4. Everyone is welcome to join in person or online.', image: 'https://images.unsplash.com/photo-1507692049790-de58290a4334?auto=format&fit=crop&w=1200&q=80' },
];

export const events = [
  { slug: 'sunday-worship', title: 'Sunday Worship', category: 'Worship', date: '2027-01-03', time: '10:00 AM', location: 'Main sanctuary', description: 'A welcoming service of worship, teaching, and communion for the whole church family.', image: 'https://images.unsplash.com/photo-1507692049790-de58290a4334?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'young-adults-fellowship', title: 'Young Adults Fellowship', category: 'Fellowship', date: '2027-01-08', time: '6:30 PM', location: 'Community Hall', description: 'An honest, open evening of conversation, food, and faith for young adults.', image: 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'women-of-grace', title: 'Women of Grace', category: 'Fellowship', date: '2027-01-09', time: '9:00 AM', location: 'Prayer room', description: 'Prayer and encouragement for women across every season of life.', image: 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1200&q=80' },
];

export const fellowships = [
  { slug: 'youth-fellowship', title: 'Youth Fellowship', myTitle: 'လူငယ်မိတ်သဟာယ', description: 'A creative, honest community where young people can ask questions and grow in faith.', schedule: 'Every Friday · 6:30 PM', location: 'Community Hall', image: 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'women-of-grace', title: 'Women of Grace', myTitle: 'အမျိုးသမီးမိတ်သဟာယ', description: 'Prayer, care, and friendship for women in every generation.', schedule: 'Every Saturday · 9:00 AM', location: 'Prayer room', image: 'https://images.unsplash.com/photo-1511632765486-a01980e01a18?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'men-of-purpose', title: 'Men of Purpose', myTitle: 'အမျိုးသားမိတ်သဟာယ', description: 'Building character, courage, and community through shared life.', schedule: 'First Saturday · 7:00 AM', location: 'Fellowship room', image: 'https://images.unsplash.com/photo-1517245386807-bb43f82c33c4?auto=format&fit=crop&w=1200&q=80' },
  { slug: 'children-church', title: "Children's Church", myTitle: 'ကလေးများအသင်းတော်', description: 'A safe, joyful place for children to discover the love of God.', schedule: 'Every Sunday · 10:00 AM', location: 'Children’s wing', image: 'https://images.unsplash.com/photo-1472162072942-cd5147eb3902?auto=format&fit=crop&w=1200&q=80' },
];

export const sermons = [
  { slug: 'hope-in-every-season', title: 'Hope in every season', speaker: 'Rev. Daniel Aung', scripture: 'Romans 15:13', date: '2026-12-20', image: 'https://images.unsplash.com/photo-1507692049790-de58290a4334?auto=format&fit=crop&w=900&q=80' },
  { slug: 'the-god-who-sees', title: 'The God who sees', speaker: 'Rev. Esther Hlaing', scripture: 'Genesis 16:13', date: '2026-12-13', image: 'https://images.unsplash.com/photo-1499209974431-9dddcece7f88?auto=format&fit=crop&w=900&q=80' },
  { slug: 'make-room-for-grace', title: 'Make room for grace', speaker: 'Rev. Daniel Aung', scripture: 'Luke 14:15–24', date: '2026-12-06', image: 'https://images.unsplash.com/photo-1519681393784-d120267933ba?auto=format&fit=crop&w=900&q=80' },
];

export const albums = [
  { slug: 'christmas-celebration-2026', title: 'Christmas Celebration 2026', count: 24, year: 2026, image: 'https://images.unsplash.com/photo-1512389142860-9c449e58a543?auto=format&fit=crop&w=1000&q=80' },
  { slug: 'church-life-2026', title: 'Church Life · 2026', count: 38, year: 2026, image: 'https://images.unsplash.com/photo-1438032005730-c779502df39b?auto=format&fit=crop&w=1000&q=80' },
  { slug: 'youth-fellowship', title: 'Youth Fellowship', count: 18, year: 2026, image: 'https://images.unsplash.com/photo-1529156069898-49953e39b3ac?auto=format&fit=crop&w=1000&q=80' },
];
