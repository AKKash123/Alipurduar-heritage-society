const http = require('http');
const fs = require('fs');
const path = require('path');
const crypto = require('crypto');

const ROOT = fs.existsSync(path.join(__dirname, 'index.php'))
  ? __dirname
  : path.resolve(__dirname, '../../public');
const DATA_DIR = path.join(ROOT, 'data');
const DATA_FILE = path.join(DATA_DIR, 'site_data.json');
const UPLOAD_DIR = path.join(ROOT, 'uploads');
const PORT = process.env.PORT || 8000;

const SESSION_MAX_MS = 3600 * 1000; // 1 hour max session lifetime
const IDLE_MAX_MS = 5 * 60 * 1000;  // 5 minutes inactivity timeout
const sessions = new Map();

function ensureDirs() {
  if (!fs.existsSync(DATA_DIR)) fs.mkdirSync(DATA_DIR, { recursive: true });
  if (!fs.existsSync(UPLOAD_DIR)) fs.mkdirSync(UPLOAD_DIR, { recursive: true });
}

function getDefaultState() {
  return {
    version: 1,
    settings: {
      brandTitle: 'ALIPURDUAR<br>HERITAGE SOCIETY',
      tag: [
        'Preserving the History, Heritage and Collective Memory of Alipurduar',
        'আলিপুরদুয়ারের ইতিহাস, ঐতিহ্য ও সম্মিলিত স্মৃতির সংরক্ষণ',
        'अलीपुरद्वार के इतिहास, विरासत और सामूहिक स्मृति का संरक्षण',
      ],
      about: [
        'Founded in 2018, the Society documents, protects and shares the heritage of the Dooars: its forts, railways, forests, tea gardens and the people who shaped them.',
        '২০১৮ সালে প্রতিষ্ঠিত এই সংস্থা ডুয়ার্সের দুর্গ, রেলপথ, বন, চা-বাগান ও মানুষের ঐতিহ্য নথিভুক্ত, সংরক্ষণ ও প্রচার করে।',
        '2018 में स्थापित यह संस्था डुआर्स की विरासत — किले, रेलमार्ग, जंगल, चाय बागान और उनसे जुड़े लोगों — का दस्तावेज़ीकरण, संरक्षण और प्रसार करती है।',
      ],
      footerMotto: 'Our Heritage | Our Responsibility | Our Future',
      copyright: '© 2026 Alipurduar Heritage Society',
      contactEmail: 'archive@alipurduarheritage.org',
      contactPhone: '+91 3564 250 100',
      contactAddress: 'Alipurduar Junction, West Bengal 736123',
      defaultLang: 0,
      theme: 'auto',
      chronologyStyle: 'vertical',
      watermarkEnabled: true,
      defaultPhotographer: 'Alipurduar Heritage Society',
      adminPass: 'admin2026',
    },
    sections: {
      hero: true, stats: true, about: true, work: true, museum: true,
      notices: true, blogs: true, members: true, mou: true,
      news: true, pubs: true, gallery: true, reviews: true, contact: true,
    },
    places: [
      { id: 'buxatr', f: 'Buxa_Tiger_Reserve_forest_2014.jpg', z: 'al', c: 'n', s: 3, ll: [26.74, 89.56], hero: true, gal: true, n: ['Buxa Tiger Reserve', 'বক্সা ব্যাঘ্র প্রকল্প', 'बक्सा टाइगर रिज़र्व'], i: ['Forested Himalayan foothills on the Bhutan border, home to tigers, elephants and many birds.', 'ভুটান সীমান্তের হিমালয়-পাদদেশের অরণ্য; বাঘ, হাতি ও বহু পাখির আবাস।', 'भूटान सीमा पर हिमालय की तलहटी का वन; बाघ, हाथी और कई पक्षियों का घर।'] },
      { id: 'buxafort', f: 'Buxa_Fort%2C_Alipurduar.jpg', z: 'al', c: 'h', s: 0, ll: [26.7967, 89.5878], a: 0, hero: true, gal: true, n: ['Buxa Fort', 'বক্সা দুর্গ', 'बक्सा किला'], i: ['Hill fort inside Buxa Tiger Reserve, later a colonial detention camp.', 'বক্সা ব্যাঘ্র প্রকল্পের ভেতরের শৈল-দুর্গ, পরে ঔপনিবেশিক বন্দিশিবির।', 'बक्सा टाइगर रिज़र्व के भीतर पहाड़ी किला, बाद में औपनिवेशिक बंदी शिविर।'] },
      { id: 'jaldapara', f: 'Elephant_Safari_in_Jaldapara_National_Park.jpg', z: 'al', c: 'n', s: 2, ll: [26.68, 89.33], a: 2, hero: true, gal: true, n: ['Jaldapara National Park', 'জলদাপাড়া জাতীয় উদ্যান', 'जलदापाड़ा राष्ट्रीय उद्यान'], i: ['National park on the Torsa floodplain, known for the one-horned rhinoceros and for elephant safaris.', 'তোর্সা নদীর বন্যাসমভূমির জাতীয় উদ্যান; একশৃঙ্গ গণ্ডার ও হাতি-সাফারির জন্য বিখ্যাত।', 'तोर्सा नदी के बाढ़ मैदान का राष्ट्रीय उद्यान; एक सींग वाले गैंडे और हाथी सफ़ारी के लिए प्रसिद्ध।'] },
      { id: 'chilapata', f: 'Entry_to_the_Chilapata_Forest.jpg', z: 'al', c: 'n', s: 3, ll: [26.52, 89.33], hero: true, gal: true, n: ['Chilapata Forest', 'চিলাপাতা বন', 'चिलापाता वन'], i: ['Dense forest between Jaldapara and Buxa, holding the ruins of Nalraja Garh.', 'জলদাপাড়া ও বক্সার মাঝের ঘন বন, নলরাজার গড়ের ধ্বংসাবশেষসহ।', 'जलदापाड़ा और बक्सा के बीच का घना जंगल, नलराजा गढ़ के खंडहरों सहित।'] },
      { id: 'jayanti', f: 'Jayanti_river_Alipurduar.jpg', z: 'al', c: 'n', s: 4, ll: [26.711, 89.578], hero: true, gal: true, n: ['Jayanti River', 'জয়ন্তী নদী', 'जयंती नदी'], i: ['Riverside forest village on the Jayanti river in Buxa.', 'বক্সার জয়ন্তী নদীর তীরে বনগ্রাম।', 'बक्सा में जयंती नदी के किनारे वन ग्राम।'] },
      { id: 'mahakal', f: 'Mahakal_cave_entrance_WLB_DSC_8653.jpg', z: 'al', c: 'c', s: 3, ll: [26.775, 89.605], hero: true, gal: true, n: ['Mahakal Cave, Buxa', 'মহাকাল গুহা, বক্সা', 'महाकाल गुफ़ा, बक्सा'], i: ['Cave shrine in the Buxa hills, visited by pilgrims and trekkers.', 'বক্সার পাহাড়ে গুহা-মন্দির; তীর্থযাত্রী ও ট্রেকাররা আসেন।', 'बक्सा की पहाड़ियों में गुफा-मंदिर, जहाँ तीर्थयात्री और ट्रेकर आते हैं।'] },
      { id: 'rajabhat', f: 'Rajabhatkhawa_Railway_Station.jpg', z: 'al', c: 'h', s: 1, ll: [26.529, 89.559], hero: true, gal: true, n: ['Rajabhatkhawa', 'রাজাভাতখাওয়া', 'राजाभातखावा'], i: ['Forest gateway to Buxa, with a railway station, nature centre and butterfly park.', 'বক্সার বনপ্রবেশদ্বার; রেল স্টেশন, প্রকৃতি কেন্দ্র ও প্রজাপতি উদ্যান আছে।', 'बक्सा का वन प्रवेशद्वार; रेलवे स्टेशन, प्रकृति केंद्र और तितली उद्यान।'] },
      { id: 'khayerbari', f: 'Leopard_Khayerbari_Dooars.jpg', z: 'al', c: 'n', s: 2, ll: [26.70, 89.26], hero: true, gal: true, n: ['South Khayerbari Leopard Rescue Centre', 'দক্ষিণ খয়েরবাড়ি লেপার্ড রেসকিউ সেন্টার', 'दक्षिण खैरबाड़ी तेंदुआ बचाव केंद्र'], i: ['Wildlife rescue centre in the Dooars that cares for rescued leopards.', 'ডুয়ার্সের বন্যপ্রাণ উদ্ধারকেন্দ্র, যেখানে উদ্ধার করা লেপার্ডদের যত্ন নেওয়া হয়।', 'डुआर्स का वन्यजीव बचाव केंद्र, जहाँ बचाए गए तेंदुओं की देखभाल होती है।'] },
      { id: 'totopara', f: 'Hut_used_for_living_by_the_TOTO_aboriginals.jpg', z: 'al', c: 'c', s: 6, ll: [26.82, 89.29], a: 4, hero: true, gal: true, n: ['Toto Para', 'টোটোপাড়া', 'तोतोपाड़ा'], i: ['Home of the Toto, one of India’s smallest tribal communities.', 'টোটো জনগোষ্ঠীর বাস, ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।', 'भारत के सबसे छोटे जनजातीय समुदायों में से एक, तोतो का घर।'] },
      { id: 'junction', f: null, z: 'al', c: 'h', s: 1, ll: [26.4873, 89.527], a: 1, hero: false, gal: false, n: ['Alipurduar Junction', 'আলিপুরদুয়ার জংশন', 'अलीपुरद्वार जंक्शन'], i: ['Rail hub of the Dooars and gateway to the Northeast.', 'ডুয়ার্সের রেল-কেন্দ্র ও উত্তর-পূর্বের প্রবেশপথ।', 'डुआर्स का रेल केंद्र और पूर्वोत्तर का प्रवेशद्वार।'] },
      { id: 'jaigaon', f: null, z: 'al', c: 'h', s: 6, ll: [26.857, 89.379], hero: false, gal: false, n: ['Jaigaon', 'জয়গাঁও', 'जयगाँव'], i: ['Border town facing Phuentsholing in Bhutan.', 'ভুটানের ফুন্টশোলিং-এর মুখোমুখি সীমান্ত শহর।', 'भूटान के फुन्टशोलिंग के सामने स्थित सीमावर्ती नगर।'] },
    ],
    articles: [
      { t: ['Buxa Fort: Gateway, Garrison, Prison', 'বক্সা দুর্গ: প্রবেশদ্বার, ছাউনি, কারাগার', 'बक्सा किला: प्रवेशद्वार, छावनी, कारागार'], p: [['Buxa Fort sits on a ridge of the Bhutan foothills and once guarded a duar, a mountain gateway into the plains.', 'After the Duar War of 1864–65, the British took control of the Dooars and the fort became a military post.', 'In the 1930s and 1940s it served as a detention camp for political prisoners, and later it sheltered refugees.', 'Today it is a trekking destination inside Buxa Tiger Reserve.'], ['বক্সা দুর্গ ভুটান সীমান্তের পাদদেশের এক শৈলশিরায় অবস্থিত।', '১৮৬৪–৬৫ সালের দুয়ার যুদ্ধের পর ব্রিটিশরা ডুয়ার্সের দখল নেয়।'], ['बक्सा किला भूटान की तलहटी की एक पहाड़ी पर स्थित है।', '1864–65 के दुआर युद्ध के बाद अंग्रेज़ों ने डुआर्स पर अधिकार किया।']] },
      { t: ['From Railway Town to District', 'রেলশহর থেকে জেলা', 'रेल नगर से ज़िले तक'], p: [['Alipurduar grew around the railway and the tea economy of the Dooars.', 'Alipurduar became a district of its own on 25 June 2014.'], ['রেলপথ ও ডুয়ার্সের চা-অর্থনীতিকে ঘিরেই আলিপুরদুয়ার গড়ে ওঠে।'], ['अलीपुरद्वार रेलवे और डुआर्स की चाय अर्थव्यवस्था के इर्द-गिर्द बसा।']] },
      { t: ['Jaldapara: Rhino Country', 'জলদাপাড়া: গণ্ডারের দেশ', 'जलदापाड़ा: गैंडों का देश'], p: [['Jaldapara lies on the floodplain of the Torsa river.', 'It became a wildlife sanctuary in 1941 and a national park in 2012.'], ['জলদাপাড়া তোর্সা নদীর বন্যাসমভূমিতে অবস্থিত।'], ['जलदापाड़ा तोर्सा नदी के बाढ़ मैदान में बसा है।']] },
      { t: ['Tea and the Making of the Dooars', 'চা ও ডুয়ার্সের গড়ে ওঠা', 'चाय और डुआर्स का निर्माण'], p: [['Tea planting began in the Dooars in the 1870s.'], ['১৮৭০-এর দশকে ডুয়ার্সে চা-চাষ শুরু হয়।'], ['1870 के दशक में डुआर्स में चाय की खेती शुरू हुई।']] },
      { t: ['The Toto of Totopara', 'টোটোপাড়ার টোটো', 'तोतोपाड़ा के तोतो'], p: [['The Toto live mainly in Totopara, a village near the Bhutan border.'], ['টোটোরা মূলত টোটোপাড়া গ্রামে বাস করেন।'], ['तोतो मुख्यतः तोतोपाड़ा गाँव में रहते हैं।']] },
    ],
    timeline: [
      { year: '1864–65', era: 'Colonial', t: ['Duar War & Treaty of Sinchula', 'দুয়ার যুদ্ধ ও সিঞ্চুলা চুক্তি', 'दुआर युद्ध और सिंचुला संधि'], d: ['The British take control of the Dooars after the Duar War; Buxa Fort becomes a strategic frontier garrison.', 'দুয়ার যুদ্ধের পর ব্রিটিশরা ডুয়ার্সের দখল নেয়।', 'दुआर युद्ध के बाद अंग्रेज़ों ने डुआर्स पर अधिकार किया।'] },
      { year: '1870s', era: 'Economy', t: ['Rise of Dooars Tea Estates', 'ডুয়ার্সে চা-বাগানের সূচনা', 'डुआर्स में चाय बागानों की शुरुआत'], d: ['Commercial tea planting begins across the foothills, bringing diverse communities to settle in the Dooars.', 'পাদদেশজুড়ে বাণিজ্যিক চা-চাষ শুরু হয়।', 'तलहटी में व्यावसायिक चाय की खेती शुरू हुई।'] },
      { year: '1930s–40s', era: 'Freedom', t: ['Buxa Detention Camp', 'বক্সা বন্দিশিবির', 'बक्सा बंदी शिविर'], d: ['Buxa Fort serves as a high-security colonial detention camp for Indian freedom fighters.', 'বক্সা দুর্গ বন্দিশিবির হিসেবে ব্যবহৃত হয়।', 'बक्सा किला बंदी शिविर के रूप में प्रयुक्त हुआ।'] },
      { year: '1950', era: 'Integration', t: ['Merger of Cooch Behar', 'কোচবিহারের সংযুক্তি', 'कूचबिहार का विलय'], d: ['The princely state of Cooch Behar merges with West Bengal.', 'কোচবিহার রাজ্য পশ্চিমবঙ্গে মিশে যায়।', 'कूचबिहार रियासत का पश्चिम बंगाल में विलय हुआ।'] },
      { year: '2014', era: 'Modern', t: ['Formation of Alipurduar District', 'আলিপুরদুয়ার জেলা গঠন', 'अलीपुरद्वार ज़िले का गठन'], d: ['On 25 June 2014, Alipurduar is carved out as the 20th district of West Bengal.', '২০১৪ সালের ২৫ জুন আলিপুরদুয়ার জেলা হয়।', '25 जून 2014 को अलीपुरद्वार ज़िला बना।'] },
    ],
    news: [
      { t: ['Heritage walk at the old station', 'পুরনো স্টেশনে হেরিটেজ ওয়াক', 'पुराने स्टेशन पर हेरिटेज वॉक'], d: '12 Nov 2026', s: ['Guided morning walk exploring Alipurduar Junction\'s colonial railway architecture.', 'আলিপুরদুয়ার জংশনের ঐতিহাসিক রেল স্থাপত্য নিয়ে প্রভাতী ভ্রমণ।', 'अलीपुरद्वार जंक्शन की ऐतिहासिक रेल वास्तुकला पर भ्रमण।'] },
      { t: ['Call for family photographs', 'পারিবারিক ছবির আহ্বান', 'पारिवारिक तस्वीरों का आह्वान'], d: '03 Dec 2026', s: ['Contribute pre-1980 family and town photographs to our community digital archive.', '১৯৮০-র আগের পারিবারিক ছবি ডিজিটাল সংগ্রহে দান করুন।', '1980 से पहले की तस्वीरें साझा करें।'] },
      { t: ['Oral history workshop', 'মৌখিক ইতিহাস কর্মশালা', 'मौखिक इतिहास कार्यशाला'], d: '20 Jan 2027', s: ['Training volunteers to record elder memories across tea gardens and forest villages.', 'প্রবীণদের স্মৃতিকথা সংরক্ষণে কর্মশালা।', 'बुजुर्गों की यादें सहेजने हेतु कार्यशाला।'] },
    ],
    notices: [
      { id: 'n1', date: '2026-12-15', category: 'Announcement', pinned: true, t: ['Call for Archival Photographs & Family Records (Pre-1980)', '১৯৮০-র পূর্ববর্তী পারিবারিক নথি ও আলোকচিত্র সংগ্রহের বিজ্ঞপ্তি', '1980 से पूर्व के पारिवारिक अभिलेख व छायाचित्र संग्रह सूचना'], b: ['Residents of Alipurduar and the Dooars are invited to share pre-1980 photographs, letters, and railway memorabilia for digital preservation.', 'আলিপুরদুয়ার ও ডুয়ার্সের বাসিন্দাদের ১৯৮০-র আগের আলোকচিত্র ও চিঠি জমা দেওয়ার অনুরোধ জানানো হচ্ছে।', 'अलीपुरद्वार व डुआर्स के निवासियों से 1980 से पूर्व की तस्वीरें साझा करने का अनुरोध है।'] },
      { id: 'n2', date: '2026-12-28', category: 'Event', pinned: false, t: ['Annual Heritage Walk & Buxa Trail Briefing', 'বার্ষিক হেরিটেজ ওয়াক ও বক্সা ট্রেইল পরিচিতি সভা', 'वार्षिक हेरिटेज वॉक एवं बक्सा ट्रेल परिचय बैठक'], b: ['Registration is open for students and researchers joining the January heritage walk from Rajabhatkhawa to Buxa Fort.', 'জানুয়ারি মাসে হেরিটেজ ওয়াকে অংশগ্রহণের জন্য নাম নথিভুক্তিকরণ চলছে।', 'जनवरी में होने वाली हेरिटेज वॉक के लिए पंजीकरण खुला है।'] },
      { id: 'n3', date: '2027-01-05', category: 'Archive', pinned: false, t: ['Digital Museum Audio Guide Updated in Bengali & Hindi', 'বাংলা ও হিন্দিতে ডিজিটাল মিউজিয়াম অডিও গাইড হালনাগাদ', 'बांग्ला और हिन्दी में डिजिटल संग्रहालय ऑडियो गाइड अद्यतन'], b: ['All archival articles in the Publications section now support browser-based Bengali, Hindi, and English audio narration.', 'প্রকাশনা বিভাগের সব প্রবন্ধ এখন বাংলা, হিন্দি ও ইংরেজি অডিও পাঠ সমর্থন করে।', 'प्रकाशन अनुभाग के सभी लेख अब ऑडियो वाचन का समर्थन करते हैं।'] },
    ],
    reviews: [
      { id: 'r1', name: 'Dr. Anirban Sen', role: 'Historian, Kolkata', rating: 5, status: 'approved', featured: true, date: '2026-10-14', text: 'An extraordinary digital archive for North Bengal. The Buxa Fort records and multilingual audio narration make local history accessible to every generation.' },
      { id: 'r2', name: 'Meera Tamang', role: 'Educator, Alipurduar', rating: 5, status: 'approved', featured: false, date: '2026-11-02', text: 'My students use the interactive heritage map and chronology every week. Having Bengali, Hindi, and English side by side is a wonderful initiative.' },
      { id: 'r3', name: 'Subhajit Roy', role: 'Wildlife Photographer', rating: 4, status: 'approved', featured: false, date: '2026-11-21', text: 'Great collection covering Jaldapara, Chilapata, and Rasikbil. Looking forward to seeing more archival railway photographs added.' },
    ],
    customSections: [],
    blogs: [
      { id: 'b1', title: 'Preserving the Wooden Bridges & Rail Heritage of Dooars', author: 'AHS Editorial Desk', date: '2026-12-10', category: 'Heritage', media: '', mediaType: 'image', photographer: 'Alipurduar Heritage Society', content: ['Across the Dooars, old meter-gauge alignments, timber culverts, and station buildings tell the story of how tea, timber, and people moved across North Bengal.', 'Our documentation team is recording surviving architectural details and oral histories from retired railway staff before they fade from memory.'] },
    ],
    members: [
      { id: 'm1', name: 'Sri / Dr. Chief Patron Name', designation: 'Chief Patron', group: 'chief_patron', bio: 'Guiding the Alipurduar Heritage Society in preserving the historical and cultural legacy of the Dooars.', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm2', name: 'Distinguished Member Name', designation: 'Distinguished Member · Historian', group: 'distinguished', bio: 'Contributing archival research, community outreach, and historical documentation across Alipurduar district.', photo: '', photographer: 'Alipurduar Heritage Society' },
    ],
    mous: [
      { id: 'mou1', title: 'Academic & Archival Heritage Documentation Agreement', partner: 'Regional Historical & Educational Institutions', date: '2026-11-15', status: 'Active MOU', summary: 'Collaborative Memorandum of Understanding for joint field surveys, student heritage walks, and digital preservation of Dooars records.', media: '', photographer: 'Alipurduar Heritage Society' },
    ],
    pubLinks: [
      { id: 'pl1', title: 'Directorate of Archaeology and Museums – West Bengal', source: 'Govt. of West Bengal (ICAD)', url: 'https://icad.wb.gov.in/directorates/archaeology.php', summary: 'Official state portal for archaeological heritage, protected monuments, and museum collections.' },
      { id: 'pl2', title: 'West Bengal Heritage Commission – Official Portal', source: 'West Bengal Heritage Commission', url: 'https://wbhc.in/', summary: 'State heritage registry, notifications, and conservation guidelines.' },
    ],
    contacts: [],
  };
}

function loadData() {
  ensureDirs();
  const def = getDefaultState();
  if (!fs.existsSync(DATA_FILE)) {
    saveData(def);
    return def;
  }
  try {
    const raw = JSON.parse(fs.readFileSync(DATA_FILE, 'utf8'));
    return {
      ...def,
      ...raw,
      settings: { ...def.settings, ...(raw.settings || {}) },
      sections: { ...def.sections, ...(raw.sections || {}) },
    };
  } catch {
    return def;
  }
}

function saveData(data) {
  ensureDirs();
  fs.writeFileSync(DATA_FILE, JSON.stringify(data, null, 2), 'utf8');
}

function publicData(data) {
  const copy = JSON.parse(JSON.stringify(data));
  if (copy.settings) delete copy.settings.adminPass;
  return copy;
}

function parseCookies(req) {
  const out = {};
  (req.headers.cookie || '').split(';').forEach(p => {
    const idx = p.indexOf('=');
    if (idx > 0) out[p.slice(0, idx).trim()] = decodeURIComponent(p.slice(idx + 1).trim());
  });
  return out;
}

function getSession(req, touch = false) {
  const c = parseCookies(req);
  if (!c.ahs_sid) return null;
  const s = sessions.get(c.ahs_sid);
  if (!s) return null;
  const now = Date.now();
  if ((now - s.loginAt) > SESSION_MAX_MS || (now - s.lastActive) > IDLE_MAX_MS) {
    sessions.delete(c.ahs_sid);
    return null;
  }
  if (touch) s.lastActive = now;
  return s;
}

function isAuthed(req, touch = false) {
  return !!getSession(req, touch);
}

function getSessionMeta(req) {
  const s = getSession(req, false);
  if (!s) return null;
  return {
    sessionExpiresAt: s.loginAt + SESSION_MAX_MS,
    sessionMaxMs: SESSION_MAX_MS,
    idleTimeoutMs: IDLE_MAX_MS,
  };
}

function readBody(req) {
  return new Promise((resolve, reject) => {
    const chunks = [];
    req.on('data', ch => chunks.push(ch));
    req.on('end', () => resolve(Buffer.concat(chunks)));
    req.on('error', reject);
  });
}

function sendJson(res, status, obj, headers = {}) {
  res.writeHead(status, { 'Content-Type': 'application/json; charset=utf-8', ...headers });
  res.end(JSON.stringify(obj));
}

const MIME = {
  '.html': 'text/html; charset=utf-8',
  '.jpg': 'image/jpeg', '.jpeg': 'image/jpeg',
  '.png': 'image/png', '.webp': 'image/webp',
  '.gif': 'image/gif', '.bmp': 'image/bmp', '.svg': 'image/svg+xml', '.avif': 'image/avif',
  '.mp4': 'video/mp4', '.webm': 'video/webm', '.ogg': 'video/ogg', '.mov': 'video/quicktime',
  '.m4v': 'video/x-m4v', '.avi': 'video/x-msvideo', '.mkv': 'video/x-matroska',
  '.css': 'text/css', '.js': 'application/javascript',
  '.json': 'application/json', '.pdf': 'application/pdf',
};

const server = http.createServer(async (req, res) => {
  const u = new URL(req.url, `http://127.0.0.1:${PORT}`);
  const p = u.pathname;

  if (p.startsWith('/data') || p.startsWith('/sql')) {
    res.writeHead(403);
    return res.end('Forbidden');
  }

  if (p === '/api.php') {
    const action = u.searchParams.get('action') || '';
    const state = loadData();
    const authed = isAuthed(req);

    if (action === 'login') {
      const body = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (body.password && body.password === state.settings.adminPass) {
        const sid = crypto.randomBytes(16).toString('hex');
        const now = Date.now();
        sessions.set(sid, { loginAt: now, lastActive: now });
        return sendJson(res, 200, {
          ok: true,
          state: publicData(state),
          session: { sessionExpiresAt: now + SESSION_MAX_MS, sessionMaxMs: SESSION_MAX_MS, idleTimeoutMs: IDLE_MAX_MS },
        }, {
          'Set-Cookie': `ahs_sid=${sid}; HttpOnly; Path=/; Max-Age=3600; SameSite=Lax`,
        });
      }
      return sendJson(res, 403, { ok: false, error: 'Incorrect password' });
    }

    if (action === 'logout') {
      const c = parseCookies(req);
      if (c.ahs_sid) sessions.delete(c.ahs_sid);
      return sendJson(res, 200, { ok: true }, { 'Set-Cookie': 'ahs_sid=; Max-Age=0; Path=/' });
    }

    if (action === 'submit_review') {
      const b = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (!b.name || !b.text) return sendJson(res, 400, { ok: false, error: 'Name and review text are required' });
      state.reviews.unshift({
        id: 'r' + Date.now(), name: String(b.name).trim(), role: String(b.role || 'Visitor').trim() || 'Visitor',
        rating: Math.max(1, Math.min(5, Number(b.rating || 5))), status: 'pending', featured: false,
        date: new Date().toISOString().slice(0, 10), text: String(b.text).trim(),
      });
      saveData(state);
      return sendJson(res, 200, { ok: true });
    }

    if (action === 'submit_contact') {
      const b = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (!b.name || !b.email || !b.msg) return sendJson(res, 400, { ok: false, error: 'All fields are required' });
      state.contacts.unshift({ name: String(b.name).trim(), email: String(b.email).trim(), msg: String(b.msg).trim(), date: new Date().toISOString().slice(0, 10) });
      saveData(state);
      return sendJson(res, 200, { ok: true });
    }

    if (!isAuthed(req, true)) return sendJson(res, 401, { ok: false, error: 'Session expired or unauthorized. Please log in again.' });

    if (action === 'save_state') {
      const b = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (!b.places || !b.settings) return sendJson(res, 400, { ok: false, error: 'Invalid payload' });
      b.settings.adminPass = state.settings.adminPass;
      saveData(b);
      return sendJson(res, 200, { ok: true, state: publicData(b) });
    }

    if (action === 'update_password') {
      const b = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (b.curPass !== state.settings.adminPass) return sendJson(res, 400, { ok: false, error: 'Current password is incorrect' });
      if (!b.newPass || b.newPass.trim().length < 4) return sendJson(res, 400, { ok: false, error: 'Password must be at least 4 characters' });
      state.settings.adminPass = b.newPass.trim();
      saveData(state);
      return sendJson(res, 200, { ok: true });
    }

    if (action === 'upload_image' || action === 'upload_media') {
      const ct = req.headers['content-type'] || '';
      const m = ct.match(/boundary=(?:"([^"]+)"|([^;]+))/i);
      if (!m) return sendJson(res, 400, { ok: false, error: 'Missing multipart boundary' });
      const boundary = m[1] || m[2];
      const rawBuf = await readBody(req);
      const rawStr = rawBuf.toString('latin1');
      const parts = rawStr.split('--' + boundary);
      const imgExts = ['.jpg', '.jpeg', '.png', '.webp', '.gif', '.bmp', '.svg', '.avif'];
      const vidExts = ['.mp4', '.webm', '.ogg', '.mov', '.m4v', '.avi', '.mkv'];
      const docExts = ['.pdf'];
      for (const part of parts) {
        const hdrEnd = part.indexOf('\r\n\r\n');
        if (hdrEnd < 0) continue;
        const hdr = part.slice(0, hdrEnd);
        const fnMatch = hdr.match(/filename="([^"]+)"/i);
        if (!fnMatch) continue;
        const ext = path.extname(fnMatch[1]).toLowerCase() || '.jpg';
        if (![...imgExts, ...vidExts, ...docExts].includes(ext)) return sendJson(res, 400, { ok: false, error: 'Unsupported file format' });
        const bodyLatin1 = part.slice(hdrEnd + 4, part.lastIndexOf('\r\n'));
        const filename = `med_${Date.now()}_${crypto.randomBytes(3).toString('hex')}${ext}`;
        fs.writeFileSync(path.join(UPLOAD_DIR, filename), Buffer.from(bodyLatin1, 'latin1'));
        const mediaType = vidExts.includes(ext) ? 'video' : docExts.includes(ext) ? 'doc' : 'image';
        return sendJson(res, 200, { ok: true, url: `uploads/${filename}`, mediaType });
      }
      return sendJson(res, 400, { ok: false, error: 'No media file found' });
    }

    if (action === 'reset_factory') {
      const def = getDefaultState();
      def.settings.adminPass = state.settings.adminPass;
      saveData(def);
      return sendJson(res, 200, { ok: true, state: publicData(def) });
    }

    if (action === 'restore_backup') {
      const b = JSON.parse((await readBody(req)).toString('utf8') || '{}');
      if (!b.places || !b.settings) return sendJson(res, 400, { ok: false, error: 'Invalid backup JSON' });
      const def = getDefaultState();
      const restored = { ...def, ...b, settings: { ...def.settings, ...(b.settings || {}) } };
      if (!restored.settings.adminPass) restored.settings.adminPass = state.settings.adminPass;
      saveData(restored);
      return sendJson(res, 200, { ok: true, state: publicData(restored) });
    }

    if (action === 'download_json') {
      const dt = new Date().toISOString().slice(0, 10);
      res.writeHead(200, {
        'Content-Type': 'application/json; charset=utf-8',
        'Content-Disposition': `attachment; filename="ahs-database-${dt}.json"`,
      });
      return res.end(JSON.stringify(state, null, 2));
    }

    if (action === 'download_sql') {
      const dt = new Date().toISOString().slice(0, 10);
      const escSql = v => "'" + String(v).replace(/\\/g, '\\\\').replace(/'/g, "''").replace(/\r/g, '\\r').replace(/\n/g, '\\n') + "'";
      let sql = `-- Alipurduar Heritage Society Database Backup (${dt})\n` +
        `CREATE TABLE IF NOT EXISTS ahs_database (id INT PRIMARY KEY, payload LONGTEXT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);\n` +
        `DELETE FROM ahs_database WHERE id = 1;\n` +
        `INSERT INTO ahs_database (id, payload) VALUES (1, ${escSql(JSON.stringify(state))});\n` +
        `CREATE TABLE IF NOT EXISTS ahs_media (id INT AUTO_INCREMENT PRIMARY KEY, filename VARCHAR(255) NOT NULL UNIQUE, mime_type VARCHAR(128) NOT NULL, media_type VARCHAR(32) NOT NULL DEFAULT 'image', file_size INT NOT NULL DEFAULT 0, data LONGBLOB NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);\n`;
      if (fs.existsSync(UPLOAD_DIR)) {
        for (const fn of fs.readdirSync(UPLOAD_DIR)) {
          if (fn.startsWith('.')) continue;
          const fp = path.join(UPLOAD_DIR, fn);
          const st = fs.statSync(fp);
          if (!st.isFile() || st.size > 16 * 1024 * 1024) continue;
          const ext = path.extname(fn).toLowerCase();
          const mime = MIME[ext] || 'application/octet-stream';
          const mt = ['.mp4', '.webm', '.ogg', '.mov', '.m4v', '.avi', '.mkv'].includes(ext) ? 'video' : ext === '.pdf' ? 'doc' : 'image';
          const hex = fs.readFileSync(fp).toString('hex');
          sql += `INSERT INTO ahs_media (filename, mime_type, media_type, file_size, data) VALUES (${escSql(fn)}, ${escSql(mime)}, ${escSql(mt)}, ${st.size}, UNHEX('${hex}')) ON DUPLICATE KEY UPDATE data = VALUES(data);\n`;
        }
      }
      res.writeHead(200, {
        'Content-Type': 'application/sql; charset=utf-8',
        'Content-Disposition': `attachment; filename="ahs-database-${dt}.sql"`,
      });
      return res.end(sql);
    }

    if (action === 'export_csv') {
      const kind = u.searchParams.get('kind') === 'contacts' ? 'contacts' : 'reviews';
      const dt = new Date().toISOString().slice(0, 10);
      const rows = kind === 'reviews'
        ? [['ID', 'Name', 'Role', 'Rating', 'Status', 'Featured', 'Date', 'Text'], ...state.reviews.map(r => [r.id, r.name, r.role, r.rating, r.status, !!r.featured, r.date, r.text])]
        : [['Name', 'Email', 'Date', 'Message'], ...state.contacts.map(c => [c.name, c.email, c.date, c.msg])];
      const csv = rows.map(r => r.map(v => '"' + String(v ?? '').replace(/"/g, '""') + '"').join(',')).join('\n');
      res.writeHead(200, {
        'Content-Type': 'text/csv; charset=utf-8',
        'Content-Disposition': `attachment; filename="ahs-${kind}-${dt}.csv"`,
      });
      return res.end(csv);
    }

    return sendJson(res, 404, { ok: false, error: 'Unknown action' });
  }

  if (p === '/visitors.php') {
    ensureDirs();
    const vFile = path.join(DATA_DIR, 'visitors.json');
    let v = { total: 0, today: 0, views: 0, date: new Date().toISOString().slice(0, 10) };
    try {
      if (fs.existsSync(vFile)) v = { ...v, ...JSON.parse(fs.readFileSync(vFile, 'utf8')) };
    } catch {}
    const todayStr = new Date().toISOString().slice(0, 10);
    if (v.date !== todayStr) { v.date = todayStr; v.today = 0; }
    if (u.searchParams.get('action') === 'hit' || req.method === 'POST') {
      const ck = parseCookies(req);
      const setCookies = [];
      v.views = (Number(v.views) || 0) + 1;
      if (!ck.ahs_v) {
        v.total = (Number(v.total) || 0) + 1;
        setCookies.push('ahs_v=1; Max-Age=31536000; Path=/; SameSite=Lax; HttpOnly');
      }
      if (ck.ahs_day !== todayStr) {
        v.today = (Number(v.today) || 0) + 1;
        setCookies.push(`ahs_day=${todayStr}; Max-Age=86400; Path=/; SameSite=Lax; HttpOnly`);
      }
      fs.writeFileSync(vFile, JSON.stringify(v, null, 2), 'utf8');
      const hdrs = setCookies.length ? { 'Set-Cookie': setCookies } : {};
      return sendJson(res, 200, { ok: true, total: v.total, today: v.today, views: v.views }, hdrs);
    }
    return sendJson(res, 200, { ok: true, total: v.total, today: v.today, views: v.views });
  }

  if (p === '/' || p === '/index.php') {
    const state = loadData();
    const pub = publicData(state);
    const authed = isAuthed(req);
    const sessionMeta = getSessionMeta(req);
    const escAttr = s => String(s || '').replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    const seoTitle = escAttr('Alipurduar Heritage Society – Digital Museum');
    const seoDesc = escAttr((pub.settings.about && pub.settings.about[0]) || 'Preserving the History, Heritage and Collective Memory of Alipurduar');
    const siteUrl = escAttr(`http://127.0.0.1:${PORT}`);
    const ogImage = escAttr(`http://127.0.0.1:${PORT}/assets/logo.jpg`);
    let html = fs.readFileSync(path.join(ROOT, 'index.php'), 'utf8');
    html = html.replace(/^<\?php[\s\S]*?\?>\s*/i, '');
    html = html.replace("<?= $publicState['settings']['brandTitle'] ?>", pub.settings.brandTitle);
    html = html.replace(/<\?=\s*htmlspecialchars\(\$seoTitle[^)]*\)\s*\?>/g, seoTitle);
    html = html.replace(/<\?=\s*htmlspecialchars\(\$seoDesc[^)]*\)\s*\?>/g, seoDesc);
    html = html.replace(/<\?=\s*htmlspecialchars\(\$siteUrl[^)]*\)\s*\?>/g, siteUrl);
    html = html.replace(/<\?=\s*htmlspecialchars\(\$ogImage[^)]*\)\s*\?>/g, ogImage);
    html = html.replace(/<\?=\s*json_encode\(\$publicState.*?\)\s*\?>/, JSON.stringify(pub));
    html = html.replace(/<\?=\s*\$isAdmin\s*\?\s*'true'\s*:\s*'false'\s*\?>/, authed ? 'true' : 'false');
    html = html.replace(/<\?=\s*json_encode\(\$sessionMeta\)\s*\?>/, JSON.stringify(sessionMeta));
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8' });
    return res.end(html);
  }

  const safePath = path.normalize(path.join(ROOT, decodeURIComponent(p)));
  const ext = path.extname(safePath).toLowerCase();
  if (ext === '.php') {
    res.writeHead(403, { 'Content-Type': 'text/plain; charset=utf-8' });
    return res.end('Forbidden');
  }
  if (!safePath.startsWith(ROOT) || !fs.existsSync(safePath) || fs.statSync(safePath).isDirectory()) {
    const errFile = path.join(ROOT, 'error.php');
    if (fs.existsSync(errFile)) {
      let errHtml = fs.readFileSync(errFile, 'utf8')
        .replace(/^<\?php[\s\S]*?\?>\s*/i, '')
        .replace(/<\?=\s*\$code\s*\?>/g, '404')
        .replace(/<\?=\s*htmlspecialchars\(\$assetBase\)\s*\?>/g, '')
        .replace(/<\?=\s*htmlspecialchars\(\$homeUrl\)\s*\?>/g, '/')
        .replace(/<\?=\s*htmlspecialchars\(\$info\['title'\]\)\s*\?>/g, 'Page Not Found')
        .replace(/<\?=\s*htmlspecialchars\(\$info\['desc'\]\)\s*\?>/g, 'The heritage record or page you requested could not be found. It may have been moved or archived.');
      res.writeHead(404, { 'Content-Type': 'text/html; charset=utf-8' });
      return res.end(errHtml);
    }
    res.writeHead(404);
    return res.end('Not found');
  }
  res.writeHead(200, { 'Content-Type': MIME[ext] || 'application/octet-stream' });
  fs.createReadStream(safePath).pipe(res);
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`Alipurduar Heritage Society server running at http://127.0.0.1:${PORT}`);
});
