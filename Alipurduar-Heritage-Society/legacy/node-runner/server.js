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
        'A Society for Heritage, Research and Environment',
        'ঐতিহ্য, গবেষণা ও পরিবেশ বিষয়ক একটি সংস্থা',
        'विरासत, शोध और पर्यावरण के लिए एक संस्था',
      ],
      about: [
        "Alipurduar Heritage Society (AHS) is a registered non-profit, non-governmental and non-political organisation under the West Bengal Societies Registration Act, 1961. AHS is committed to preserving, researching and promoting the rich historical, cultural, archaeological and ecological heritage of Alipurduar and the wider Dooars region of West Bengal.\n\nInitiated in 2024 by Dr. Subhamay Dutta, who serves as its Founding Secretary, the Society aims to bring together scholars, writers, archaeologists, anthropologists, academicians and heritage enthusiasts on a common platform. AHS has received encouragement, institutional support and patronage from the government and local administration, which have contributed to its heritage-related initiatives and activities.\n\nDr. Debashish Dey serves as the Assistant Secretary and plays an important role in coordinating the Society's activities.\n\nThe Society has been guided and supported by distinguished personalities from academic and administrative fields. Professor Sarit Kumar Choudhuri, Vice-Chancellor of Alipurduar University and an eminent anthropologist, serves as its Chief Patron. Debabrata Roy, WBCS (Exe.), former Sub-Divisional Officer of Alipurduar, is a founding member and served as the Society's founding Chief Patron.\n\nSince its inception, AHS has been working to document and promote the lesser-known histories, traditions and cultural heritage of the region. Its initiatives include scholarly research, archival documentation, heritage publications, archaeological exploration, public awareness programmes and proposals for the conservation of important historical sites such as Buxa Fort and Nal Raja Garh.\n\nThe Society believes that heritage extends beyond monuments and historical buildings to include the memories, traditions, communities, ecology and shared experiences that shape a region's identity. Through continued collaboration with government departments, the administration, universities, scholars and local communities, AHS seeks to strengthen heritage awareness, encourage public participation and promote responsible heritage tourism.\n\nVision: Preserving the Past, Inspiring the Future.",
        "আলিপুরদুয়ার হেরিটেজ সোসাইটি (AHS) পশ্চিমবঙ্গ সোসাইটিজ রেজিস্ট্রেশন অ্যাক্ট, ১৯৬১-এর অধীনে নিবন্ধিত একটি অলাভজনক, অসরকারি ও অরাজনৈতিক সংস্থা। আলিপুরদুয়ার ও বৃহত্তর ডুয়ার্স অঞ্চলের সমৃদ্ধ ঐতিহাসিক, সাংস্কৃতিক, প্রত্নতাত্ত্বিক ও পরিবেশগত ঐতিহ্য সংরক্ষণ, গবেষণা ও প্রচারে এই সংস্থা প্রতিশ্রুতিবদ্ধ।\n\n২০২৪ সালে প্রতিষ্ঠাতা সম্পাদক ড. শুভময় দত্তের উদ্যোগে শুরু হওয়া এই সংস্থা গবেষক, লেখক, প্রত্নতত্ত্ববিদ, নৃতত্ত্ববিদ, শিক্ষাবিদ ও ঐতিহ্যপ্রেমীদের এক অভিন্ন মঞ্চে যুক্ত করার লক্ষ্যে কাজ করছে। সরকারি ও স্থানীয় প্রশাসনের উৎসাহ, প্রাতিষ্ঠানিক সহায়তা ও পৃষ্ঠপোষকতা সংস্থার উদ্যোগগুলোকে এগিয়ে নিয়ে যেতে গুরুত্বপূর্ণ ভূমিকা রেখেছে।\n\nসহ-সম্পাদক ড. দেবাশিস দে সংস্থার বিভিন্ন কার্যক্রম সমন্বয়ে গুরুত্বপূর্ণ ভূমিকা পালন করেন।\n\nশিক্ষা ও প্রশাসনিক ক্ষেত্রের বিশিষ্ট ব্যক্তিবর্গ এই সংস্থাকে দিকনির্দেশনা ও সহায়তা প্রদান করে আসছেন। আলিপুরদুয়ার বিশ্ববিদ্যালয়ের উপাচার্য ও বিশিষ্ট নৃতত্ত্ববিদ অধ্যাপক সরিৎ কুমার চৌধুরী সংস্থার প্রধান পৃষ্ঠপোষক হিসেবে দায়িত্ব পালন করছেন। আলিপুরদুয়ারের প্রাক্তন মহকুমা শাসক দেবব্রত রায়, ডব্লিউবিসিএস (এক্সিকিউটিভ), সংস্থার একজন প্রতিষ্ঠাতা সদস্য এবং প্রতিষ্ঠাকালীন প্রধান পৃষ্ঠপোষক হিসেবে দায়িত্ব পালন করেছেন।\n\nপ্রতিষ্ঠার পর থেকে AHS এই অঞ্চলের স্বল্পপরিচিত ইতিহাস, ঐতিহ্য ও সাংস্কৃতিক ধারা নথিভুক্ত ও প্রচারে কাজ করে চলেছে—যার মধ্যে রয়েছে গবেষণা, সংগ্রহশালা নথিভুক্তকরণ, ঐতিহ্য প্রকাশনা, প্রত্নতাত্ত্বিক অনুসন্ধান, জনসচেতনতা কর্মসূচি এবং বক্সা দুর্গ ও নলরাজার গড়ের মতো গুরুত্বপূর্ণ ঐতিহাসিক স্থান সংরক্ষণের প্রস্তাব।\n\nদৃষ্টিভঙ্গি: অতীতের সংরক্ষণ, ভবিষ্যতের অনুপ্রেরণা।",
        "अलीपुरद्वार हेरिटेज सोसाइटी (AHS) पश्चिम बंगाल सोसाइटी पंजीकरण अधिनियम, 1961 के अंतर्गत पंजीकृत एक गैर-लाभकारी, गैर-सरकारी और गैर-राजनीतिक संगठन है। AHS अलीपुरद्वार और पश्चिम बंगाल के व्यापक डुआर्स क्षेत्र की समृद्ध ऐतिहासिक, सांस्कृतिक, पुरातात्विक और पारिस्थितिक विरासत के संरक्षण, शोध और संवर्धन के लिए प्रतिबद्ध है।\n\n2024 में संस्थापक सचिव डॉ. शुभमय दत्ता द्वारा प्रारंभ की गई यह संस्था विद्वानों, लेखकों, पुरातत्वविदों, मानवविज्ञानियों, शिक्षाविदों और विरासत प्रेमियों को एक साझा मंच पर लाने का लक्ष्य रखती है। सरकार और स्थानीय प्रशासन से प्राप्त प्रोत्साहन, संस्थागत सहयोग और संरक्षण ने इसकी विरासत पहलों को सशक्त किया है।\n\nडॉ. देबाशीष दे सहायक सचिव के रूप में संस्था की गतिविधियों के समन्वय में महत्वपूर्ण भूमिका निभाते हैं।\n\nशैक्षणिक और प्रशासनिक क्षेत्र की प्रतिष्ठित हस्तियों का मार्गदर्शन और सहयोग संस्था को प्राप्त है। अलीपुरद्वार विश्वविद्यालय के कुलपति एवं प्रख्यात मानवविज्ञानी प्रोफेसर सरित कुमार चौधुरी इसके मुख्य संरक्षक हैं। अलीपुरद्वार के पूर्व अनुमंडल अधिकारी देबब्रत रॉय, WBCS (Exe.), संस्था के संस्थापक सदस्य हैं और उन्होंने संस्थापक मुख्य संरक्षक के रूप में सेवा दी है।\n\nस्थापना के बाद से AHS क्षेत्र के कम-ज्ञात इतिहास, परंपराओं और सांस्कृतिक विरासत के दस्तावेज़ीकरण और प्रचार के लिए कार्य कर रहा है—जिसमें शोध, अभिलेखीय दस्तावेज़ीकरण, विरासत प्रकाशन, पुरातात्विक अन्वेषण, जन-जागरूकता कार्यक्रम और बक्सा किला तथा नलराजा गढ़ जैसे महत्वपूर्ण स्थलों के संरक्षण के प्रस्ताव शामिल हैं।\n\nदृष्टि: अतीत का संरक्षण, भविष्य की प्रेरणा।",
      ],
      footerMotto: 'Preserving the Past, Inspiring the Future',
      copyright: '© 2026 Alipurduar Heritage Society',
      contactEmail: 'ahs.apd2024@gmail.com',
      contactPhone: '+91 3564 250 100',
      contactAddress: 'Alipurduar Junction, West Bengal 736123',
      defaultLang: 0,
      theme: 'auto',
      chronologyStyle: 'vertical',
      watermarkEnabled: true,
      defaultPhotographer: 'Alipurduar Heritage Society',
      noticeAutoScroll: true,
      adminPass: 'admin2026',
    },
    sections: {
      home: true, hero: true, stats: true, about: true, work: true, museum: true,
      photos: true, docs: true, sites: true, oral: true, comm: true, pers: true, maps: true, research: true,
      notices: true, blogs: true, members: true, mou: true, consultation: true,
      news: true, pubs: true, gallery: true, reviews: true, contact: true,
      langSwitcher: true, themeBtn: true,
    },
    navButtons: {},
    places: [
      { id: 'buxatr', f: 'Buxa_Tiger_Reserve_forest_2014.jpg', z: 'al', c: 'n', s: 3, ll: [26.74, 89.56], hero: true, gal: true, n: ['Buxa Tiger Reserve', 'বক্সা ব্যাঘ্র প্রকল্প', 'बक्सा टाइगर रिज़र्व'], i: ['Forested Himalayan foothills on the Bhutan border, home to tigers, elephants and many birds.', 'ভুটান সীমান্তের হিমালয়-পাদদেশের অরণ্য; বাঘ, হাতি ও বহু পাখির আবাস।', 'भूटान सीमा पर हिमालय की तलहटी का वन; बाघ, हाथी और कई पक्षियों का घर।'] },
      { id: 'buxafort', f: null, url: 'assets/ahs/buxa_fort_archival.jpg', mediaType: 'image', photographer: 'Alipurduar Heritage Society', z: 'al', c: 'h', s: 0, ll: [26.7967, 89.5878], a: 0, hero: true, gal: true, n: ['Buxa Fort (Archival View)', 'বক্সা দুর্গ (ঐতিহাসিক আলোকচিত্র)', 'बक्सा किला (ऐतिहासिक छायाचित्र)'], i: ['Historic barracks and hill ridge at Buxa Fort inside Buxa Tiger Reserve, later a colonial detention camp.', 'বক্সা ব্যাঘ্র প্রকল্পের ভেতরের শৈল-দুর্গ ও ব্যারাকের ঐতিহাসিক আলোকচিত্র, পরে ঔপনিবেশিক বন্দিশিবির।', 'बक्सा टाइगर रिज़र्व के भीतर ऐतिहासिक बक्सा किला और बैरक का दुर्लभ छायाचित्र।'] },
      { id: 'nalrajagarh', f: null, url: 'assets/ahs/nal_raja_garh.jpg', mediaType: 'image', photographer: 'Alipurduar Heritage Society', z: 'al', c: 'h', s: 3, ll: [26.565, 89.383], hero: true, gal: true, n: ['Nal Raja Garh, Chilapata', 'নলরাজার গড়, চিলাপাতা', 'नलराजा गढ़, चिलापाता'], i: ['Ancient brick fortification ruins (5th century Gupta period) deep inside Chilapata Forest.', 'চিলাপাতা বনের গভীরে প্রাচীন ইটের তৈরি দুর্গ ও তোরণের ধ্বংসাবশেষ।', 'चिलापाता वन के भीतर प्राचीन ईंट किलेबंदी (गुप्त काल) के अवशेष।'] },
      { id: 'jaldapara', f: 'Elephant_Safari_in_Jaldapara_National_Park.jpg', z: 'al', c: 'n', s: 2, ll: [26.68, 89.33], a: 2, hero: true, gal: true, n: ['Jaldapara National Park', 'জলদাপাড়া জাতীয় উদ্যান', 'जलदापाड़ा राष्ट्रीय उद्यान'], i: ['National park on the Torsa floodplain, known for the one-horned rhinoceros and for elephant safaris.', 'তোর্সা নদীর বন্যাসমভূমির জাতীয় উদ্যান; একশৃঙ্গ গণ্ডার ও হাতি-সাফারির জন্য বিখ্যাত।', 'तोर्सा नदी के बाढ़ मैदान का राष्ट्रीय उद्यान; एक सींग वाले गैंडे और हाथी सफ़ारी के लिए प्रसिद्ध।'] },
      { id: 'chilapata', f: 'Entry_to_the_Chilapata_Forest.jpg', z: 'al', c: 'n', s: 3, ll: [26.52, 89.33], hero: true, gal: true, n: ['Chilapata Forest', 'চিলাপাতা বন', 'चिलापाता वन'], i: ['Dense forest between Jaldapara and Buxa, holding the ruins of Nalraja Garh.', 'জলদাপাড়া ও বক্সার মাঝের ঘন বন, নলরাজার গড়ের ধ্বংসাবশেষসহ।', 'जलदापाड़ा और बक्सा के बीच का घना जंगल, नलराजा गढ़ के खंडहरों सहित।'] },
      { id: 'jayanti', f: 'Jayanti_river_Alipurduar.jpg', z: 'al', c: 'n', s: 4, ll: [26.711, 89.578], hero: true, gal: true, n: ['Jayanti River', 'জয়ন্তী নদী', 'जयंती नदी'], i: ['Riverside forest village on the Jayanti river in Buxa.', 'বক্সার জয়ন্তী নদীর তীরে বনগ্রাম।', 'बक्सा में जयंती नदी के किनारे वन ग्राम।'] },
      { id: 'mahakal', f: 'Mahakal_cave_entrance_WLB_DSC_8653.jpg', z: 'al', c: 'c', s: 3, ll: [26.775, 89.605], hero: true, gal: true, n: ['Mahakal Cave, Buxa', 'মহাকাল গুহা, বক্সা', 'महाकाल गुफ़ा, बक्सा'], i: ['Cave shrine in the Buxa hills, visited by pilgrims and trekkers.', 'বক্সার পাহাড়ে গুহা-মন্দির; তীর্থযাত্রী ও ট্রেকাররা আসেন।', 'बक्सा की पहाड़ियों में गुफा-मंदिर, जहाँ तीर्थयात्री और ट्रेकर आते हैं।'] },
      { id: 'rajabhat', f: 'Rajabhatkhawa_Railway_Station.jpg', z: 'al', c: 'h', s: 1, ll: [26.529, 89.559], hero: true, gal: true, n: ['Rajabhatkhawa', 'রাজাভাতখাওয়া', 'राजाभातखावा'], i: ['Forest gateway to Buxa, with a railway station, nature centre and butterfly park.', 'বক্সার বনপ্রবেশদ্বার; রেল স্টেশন, প্রকৃতি কেন্দ্র ও প্রজাপতি উদ্যান আছে।', 'बक्सा का वन प्रवेशद्वार; रेलवे स्टेशन, प्रकृति केंद्र और तितली उद्यान।'] },
      { id: 'khayerbari', f: 'Leopard_Khayerbari_Dooars.jpg', z: 'al', c: 'n', s: 2, ll: [26.70, 89.26], hero: true, gal: true, n: ['South Khayerbari Leopard Rescue Centre', 'দক্ষিণ খয়েরবাড়ি লেপার্ড রেসকিউ সেন্টার', 'दक्षिण खैरबाड़ी तेंदुआ बचाव केंद्र'], i: ['Wildlife rescue centre in the Dooars that cares for rescued leopards.', 'ডুয়ার্সের বন্যপ্রাণ উদ্ধারকেন্দ্র, যেখানে উদ্ধার করা লেপার্ডদের যত্ন নেওয়া হয়।', 'डुआर्स का वन्यजीव बचाव केंद्र, जहाँ बचाए गए तेंदुओं की देखभाल होती है।'] },
      { id: 'totopara', f: 'Hut_used_for_living_by_the_TOTO_aboriginals.jpg', z: 'al', c: 'c', s: 6, ll: [26.82, 89.29], a: 4, hero: true, gal: true, n: ['Toto Para', 'টোটোপাড়া', 'तोतोपाड़ा'], i: ['Home of the Toto, one of India’s smallest tribal communities.', 'টোটো জনগোষ্ঠীর বাস, ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।', 'भारत के सबसे छोटे जनजातीय समुदायों में से एक, तोतो का घर।'] },
      { id: 'junction', f: null, z: 'al', c: 'h', s: 1, ll: [26.4873, 89.527], a: 1, hero: false, gal: false, n: ['Alipurduar Junction', 'আলিপুরদুয়ার জংশন', 'अलीपुरद्वार जंक्शन'], i: ['Rail hub of the Dooars and gateway to the Northeast.', 'ডুয়ার্সের রেল-কেন্দ্র ও উত্তর-পূর্বের প্রবেশপথ।', 'डुआर्स का रेल केंद्र और पूर्वोत्तर का प्रवेशद्वार।'] },
      { id: 'jaigaon', f: null, z: 'al', c: 'h', s: 6, ll: [26.857, 89.379], hero: false, gal: false, n: ['Jaigaon', 'জয়গাঁও', 'जयगाँव'], i: ['Border town facing Phuentsholing in Bhutan.', 'ভুটানের ফুন্টশোলিং-এর মুখোমুখি সীমান্ত শহর।', 'भूटान के फुन्टशोलिंग के सामने स्थित सीमावर्ती नगर।'] },
      { id: 'ahs150launch', f: null, url: 'assets/ahs/ahs_150_launch.jpg', mediaType: 'image', photographer: 'Alipurduar Heritage Society', z: 'al', c: 'c', s: 1, ll: [26.489, 89.527], hero: true, gal: true, n: ['Alipurduar 150 Years & Digital Archive Launch', 'আলিপুরদুয়ার সার্ধশতবর্ষ ও ডিজিটাল আর্কাইভ উদ্বোধন', 'अलीपुरद्वार 150 वर्ष एवं डिजिटल अभिलेखागार लोकार्पण'], i: ['Inauguration of the commemorative volume Smritite O Oitijhye Alipurduar 150 and the AHS Digital Archive & Website (29 Nov 2026).', 'আলিপুরদুয়ার মহকুমার গৌরবময় ১৫০ বছর (১৮৭৬–২০২৬) উপলক্ষে স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভের উদ্বোধন।', 'अलीपुरद्वार उपखंड के 150 वर्षों (1876–2026) पर स्मारक ग्रंथ एवं डिजिटल अभिलेखागार का लोकार्पण।'] },
    ],
    articles: [
      { t: ['Buxa Fort: Gateway, Garrison, Prison', 'বক্সা দুর্গ: প্রবেশদ্বার, ছাউনি, কারাগার', 'बक्सा किला: प्रवेशद्वार, छावनी, कारागार'], media: 'assets/ahs/buxa_fort_archival.jpg', mediaType: 'image', photographer: 'Alipurduar Heritage Society', p: [['Buxa Fort sits on a ridge of the Bhutan foothills and once guarded a duar, a mountain gateway into the plains.', 'After the Duar War of 1864–65, the British took control of the Dooars and the fort became a military post.', 'In the 1930s and 1940s it served as a detention camp for political prisoners, and later it sheltered refugees.', 'Today it is a trekking destination inside Buxa Tiger Reserve.'], ['বক্সা দুর্গ ভুটান সীমান্তের পাদদেশের এক শৈলশিরায় অবস্থিত।', '১৮৬৪–৬৫ সালের দুয়ার যুদ্ধের পর ব্রিটিশরা ডুয়ার্সের দখল নেয়।'], ['बक्सा किला भूटान की तलहटी की एक पहाड़ी पर स्थित है।', '1864–65 के दुआर युद्ध के बाद अंग्रेज़ों ने डुआर्स पर अधिकार किया।']] },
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
      { t: ['Alipurduar 150 Years: Commemorative Volume & Digital Archive Launch', 'আলিপুরদুয়ার মহকুমার ১৫০ বছর: স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভের উদ্বোধন', 'अलीपुरद्वार के 150 वर्ष: स्मारक ग्रंथ एवं डिजिटल अभिलेखागार का लोकार्पण'], d: '29 Nov 2026', media: 'assets/ahs/ahs_150_launch.jpg', mediaType: 'image', photographer: 'Alipurduar Heritage Society', s: ['Alipurduar Heritage Society inaugurated the commemorative volume Smritite O Oitijhye Alipurduar 150 (1876–2026) alongside the official Digital Museum & Archive portal.', 'আলিপুরদুয়ার হেরিটেজ সোসাইটির উদ্যোগে গৌরবময় ১৫০ অনুষ্ঠানে স্মারক গ্রন্থ ও ডিজিটাল আর্কাইভ উদ্বোধন করা হয়।', 'अलीपुरद्वार हेरिटेज सोसाइटी द्वारा 150 वर्ष के उपलक्ष्य में स्मारक ग्रंथ एवं डिजिटल संग्रहालय पोर्टल का लोकार्पण किया गया।'] },
      { t: ['Uttarer Saradin: Sardhashatabarsha Utsav & Online Heritage Archive', 'উত্তরের সারাদিন: সার্ধশতবর্ষ উদযাপন ও ডিজিটাল মিউজিয়াম', 'उत्तरर सारादिन: सार्धशतवर्ष उत्सव और डिजिटल संग्रहालय'], d: '25 Nov 2026', media: 'assets/ahs/press_uttarer_saradin.jpg', mediaType: 'image', photographer: 'Uttarer Saradin Press Archive', s: ['Regional daily coverage announcing the 29 November celebration, publication of Smritite O Oitijhye Alipurduar 150, and the dedicated online museum.', '২৯ নভেম্বর সার্ধশতবর্ষ উৎসব, স্মারক গ্রন্থ প্রকাশ ও ডিজিটাল মিউজিয়াম নিয়ে উত্তরের সারাদিন পত্রিকার প্রতিবেদন।', '29 नवंबर के सार्धशतवर्ष समारोह, पुस्तक विमोचन और ऑनलाइन डिजिटल संग्रहालय पर समाचार पत्र की रिपोर्ट।'] },
      { t: ['Himalaya Darpan: Alipurduar 150-Year Celebration & Research Volume', 'হিমালয় দর্পণ: আলিপুরদুয়ারের ১৫০ বছর উদযাপন ও গবেষণা গ্রন্থ', 'हिमालय दर्पण: अलीपुरद्वार के 150 वर्ष एवं शोध ग्रंथ की चर्चा'], d: '26 Nov 2026', media: 'assets/ahs/press_himalaya_darpan.jpg', mediaType: 'image', photographer: 'Himalaya Darpan (Siliguri Edition)', s: ['Siliguri Edition (Page 11) report highlighting AHS Founding Secretary Dr. Subhamay Dutta, scholarly contributors, and the Digital Archive launch.', 'শিলিগুড়ি সংস্করণে (পৃষ্ঠা ১১) আলিপুরদুয়ার হেরিটেজ সোসাইটির ১৫০ বছর উদযাপন ও ডিজিটাল সংগ্রহশালার প্রতিবেদন প্রকাশিত হয়েছে।', 'सिलीगुड़ी संस्करण (पृष्ठ 11) में 150 वर्ष समारोह और डिजिटल अभिलेखागार के शुभारंभ पर प्रकाशित विशेष समाचार।'] },
      { t: ['Preparatory Convention at Red Cross Bhavan: 150 Years of Subdivision', 'মহকুমার সার্ধশতবর্ষ উদযাপনের প্রস্তুতি সভা (রেড ক্রস ভবন)', 'अनुमंडल के 150 वर्ष समारोह की तैयारी बैठक (रेड क्रॉस भवन)'], d: '05 Nov 2026', media: 'assets/ahs/press_mahakuma_150.jpg', mediaType: 'image', photographer: 'Damini Saha · Press Archive', s: ['Feature report on the preparatory meeting convened by AHS at Red Cross Bhavan, Alipurduar, uniting researchers and historians.', 'আলিপুরদুয়ার রেড ক্রস ভবনে হেরিটেজ সোসাইটির প্রস্তুতি সভা নিয়ে দামিনী সাহার প্রতিবেদন।', 'रेड क्रॉस भवन में अलीपुरद्वार हेरिटेज सोसाइटी की तैयारी बैठक पर प्रकाशित लेख।'] },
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
      { id: 'm_cp1', name: 'Smreeta Subba, WBCS (Exe.)', designation: 'Sub-Divisional Officer, Alipurduar', group: 'chief_patron', tenure: 'November 2026 – Present', bio: 'Sub-Divisional Officer of Alipurduar serving as Chief Patron of Alipurduar Heritage Society.', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_cp2', name: 'Richard Lepcha, WBCS (Exe.)', designation: 'Sub-Divisional Officer, Alipurduar', group: 'chief_patron', tenure: 'March 2026 to November 2026', bio: 'Served as Sub-Divisional Officer of Alipurduar and Chief Patron of Alipurduar Heritage Society.', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_cp3', name: 'Debabrata Roy, WBCS (Exe.)', designation: 'Former Sub-Divisional Officer, Alipurduar · Founding Chief Patron', group: 'chief_patron', tenure: '1st May 2025 to March 2026', bio: 'Former Sub-Divisional Officer of Alipurduar, founding member and founding Chief Patron of the Society.', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_cp4', name: 'Professor Sarit Kumar Choudhuri', designation: 'Vice-Chancellor, Alipurduar University', group: 'chief_patron', tenure: 'Academic Chief Patron', bio: 'Vice-Chancellor of Alipurduar University and an eminent anthropologist guiding the Society.', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c1', name: 'Dr. Sulekha Pandit', designation: 'President (Acting)', group: 'committee', tenure: '2026 – 2027', bio: '', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c2', name: 'Anup Ranjan Dey', designation: 'Vice President', group: 'committee', tenure: '2026 – 2027', bio: '', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c3', name: 'Dr. Subhamay Dutta', designation: 'Secretary', group: 'committee', tenure: '2026 – 2027', bio: 'Founding Secretary (initiated AHS in 2024)', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c4', name: 'Dr. Debasish Dey', designation: 'Assistant Secretary', group: 'committee', tenure: '2026 – 2027', bio: '', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c5', name: 'Dr. Arijit Saha', designation: 'Treasurer', group: 'committee', tenure: '2026 – 2027', bio: '', photo: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'm_c6', name: 'Bipul Oraon', designation: 'Treasurer', group: 'committee', tenure: '2026 – 2027', bio: '', photo: '', photographer: 'Alipurduar Heritage Society' },
    ],
    associates: [],
    mous: [
      { id: 'mou1', title: 'Academic & Archival Heritage Documentation Agreement', partner: 'Regional Historical & Educational Institutions', date: '2026-11-15', status: 'Active MOU', summary: 'Collaborative Memorandum of Understanding for joint field surveys, student heritage walks, and digital preservation of Dooars records.', media: '', photographer: 'Alipurduar Heritage Society' },
    ],
    pubLinks: [
      { id: 'pl1', title: 'Directorate of Archaeology and Museums – West Bengal', source: 'Govt. of West Bengal (ICAD)', url: 'https://icad.wb.gov.in/directorates/archaeology.php', summary: 'Official state portal for archaeological heritage, protected monuments, and museum collections.' },
      { id: 'pl2', title: 'West Bengal Heritage Commission – Official Portal', source: 'West Bengal Heritage Commission', url: 'https://wbhc.in/', summary: 'State heritage registry, notifications, and conservation guidelines.' },
    ],
    communities: [
      { id: 'comm1', t: ['Toto', 'টোটো', 'तोतो'], desc: ['Indigenous community of Totopara near the Bhutan border, recognized as a Particularly Vulnerable Tribal Group.', 'ভুটান সীমান্তের কাছে টোটোপাড়ায় বসবাসকারী ভারতের অন্যতম ক্ষুদ্র আদিবাসী সম্প্রদায়।', 'भूटान सीमा के पास तोतोपाड़ा में रहने वाला प्रमुख जनजातीय समुदाय।'], media: '', mediaType: 'image', photographer: 'Alipurduar Heritage Society', placeId: 'totopara', pdf: '' },
      { id: 'comm2', t: ['Mech', 'মেচ', 'मेच'], desc: ['Bodo-Kachari indigenous community historically settled across the forest edges and river valleys of the Dooars.', 'ডুয়ার্সের বনাঞ্চল ও নদী উপত্যকায় ঐতিহাসিকভাবে বসবাসকারী বোড়ো-কাছাড়ি জনগোষ্ঠী।', 'डुआर्स के वन क्षेत्रों और नदी घाटियों में ऐतिहासिक रूप से बसा बोडो-कछारी समुदाय।'], media: '', mediaType: 'image', photographer: 'Alipurduar Heritage Society', placeId: '', pdf: '' },
      { id: 'comm3', t: ['Rajbanshi', 'রাজবংশী', 'राजबंशी'], desc: ['Indigenous community of North Bengal and the Dooars celebrated for Bhawaiya folk songs, agrarian traditions, and regional heritage.', 'উত্তরবঙ্গ ও ডুয়ার্সের ভূমিপুত্র জনগোষ্ঠী; ভাওয়াইয়া সংগীত ও লোকঐতিহ্যের ধারক।', 'उत्तर बंगाल और डुआर्स का मूल समुदाय, जो भवाईया लोकगीतों और समृद्ध सांस्कृतिक परंपराओं के लिए प्रसिद्ध है।'], media: '', mediaType: 'image', photographer: 'Alipurduar Heritage Society', placeId: '', pdf: '' },
      { id: 'comm4', t: ['Santhal', 'সাঁওতাল', 'संथाल'], desc: ['Vibrant community across the Dooars tea belt preserving Sohrai wall art, Karam festivities, and rich oral heritage.', 'ডুয়ার্সের চা-বাগান অঞ্চলে সহরাই শিল্প, করম উৎসব ও সমৃদ্ধ মৌখিক ঐতিহ্যের ধারক জনগোষ্ঠী।', 'डुआर्स के चाय बागान क्षेत्र में सोहराई कला, करम उत्सव और समृद्ध मौखिक परंपराओं को संजोए हुए समुदाय।'], media: '', mediaType: 'image', photographer: 'Alipurduar Heritage Society', placeId: '', pdf: '' },
    ],
    oralHistory: [
      { id: 'oral1', t: ['Railway families', 'রেল পরিবারের কথা', 'रेल परिवारों की बातें'], narrator: 'Alipurduar Junction Elders', place: 'Alipurduar Junction', year: '1950s–1980s', desc: ['Personal recollections of locomotive drivers, station masters, and railway colony families who shaped Alipurduar Junction.', 'আলিপুরদুয়ার জংশন গড়ে তোলা রেল চালক, স্টেশন মাস্টার ও রেল কলোনির পরিবারের স্মৃতিকথা।', 'अलीपुरद्वार जंक्शन को आकार देने वाले रेल चालकों, स्टेशन मास्टरों और रेल कॉलोनी के परिवारों की यादें।'], media: '', mediaType: 'image', audio: '', pdf: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'oral2', t: ['Tea garden workers', 'চা-শ্রমিকের কথা', 'चाय श्रमिकों की बातें'], narrator: 'Dooars Tea Estate Voices', place: 'Kalchini & Madarihat Tea Belt', year: '1940s–1970s', desc: ['Spoken memories of Santhal, Oraon, Munda, and Nepali families working across historic Dooars tea estates.', 'ডুয়ার্সের ঐতিহাসিক চা-বাগানের সাঁওতাল, ওরাওঁ, মুন্ডা ও নেপালি পরিবারের জীবন-অভিজ্ঞতা ও স্মৃতিকথা।', 'ऐतिहासिक डुआर्स चाय बागानों में काम करने वाले संथाल, उराँव, मुंडा और नेपाली परिवारों की मौखिक स्मृतियाँ।'], media: '', mediaType: 'image', audio: '', pdf: '', photographer: 'Alipurduar Heritage Society' },
      { id: 'oral3', t: ['Border traders', 'সীমান্ত ব্যবসায়ী', 'सीमा व्यापारी'], narrator: 'Buxa & Jaigaon Trade Archive', place: 'Buxa Duar & Jaigaon', year: 'Pre-1960s', desc: ['Accounts of cross-foothill trade routes connecting Alipurduar, Buxa, and Bhutan through generations.', 'আলিপুরদুয়ার, বক্সা ও ভুটানের মধ্যকার ঐতিহাসিক সীমান্ত বাণিজ্য পথের স্মৃতি ও বিবরণ।', 'अलीपुरद्वार, बक्सा और भूटान को जोड़ने वाले पारंपरिक सीमा व्यापार मार्गों के संस्मरण।'], media: '', mediaType: 'image', audio: '', pdf: '', photographer: 'Alipurduar Heritage Society' },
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
  '.mp3': 'audio/mpeg', '.wav': 'audio/wav', '.m4a': 'audio/mp4', '.aac': 'audio/aac',
  '.flac': 'audio/flac', '.oga': 'audio/ogg', '.opus': 'audio/opus',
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

    if (action === 'ping') {
      return sendJson(res, 200, { ok: true, session: getSessionMeta(req) });
    }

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
      const audExts = ['.mp3', '.wav', '.m4a', '.aac', '.flac', '.oga', '.opus'];
      const docExts = ['.pdf'];
      for (const part of parts) {
        const hdrEnd = part.indexOf('\r\n\r\n');
        if (hdrEnd < 0) continue;
        const hdr = part.slice(0, hdrEnd);
        const fnMatch = hdr.match(/filename="([^"]+)"/i);
        if (!fnMatch) continue;
        const ext = path.extname(fnMatch[1]).toLowerCase() || '.jpg';
        if (![...imgExts, ...vidExts, ...audExts, ...docExts].includes(ext)) return sendJson(res, 400, { ok: false, error: 'Unsupported file format' });
        const bodyLatin1 = part.slice(hdrEnd + 4, part.lastIndexOf('\r\n'));
        const filename = `med_${Date.now()}_${crypto.randomBytes(3).toString('hex')}${ext}`;
        fs.writeFileSync(path.join(UPLOAD_DIR, filename), Buffer.from(bodyLatin1, 'latin1'));
        const mediaType = vidExts.includes(ext) ? 'video' : audExts.includes(ext) ? 'audio' : docExts.includes(ext) ? 'doc' : 'image';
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
    const seoDesc = escAttr(((pub.settings.about && pub.settings.about[0]) || 'Preserving the History, Heritage and Collective Memory of Alipurduar').split(/\n+/)[0]);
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
