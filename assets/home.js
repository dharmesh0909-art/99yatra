(() => {
  "use strict";
  const I18N = {
    en: {
      dir: "ltr", speech: "en-IN", name: "English",
      brandSub: "TRAVEL · HOTELS · HOSTELS",
      navHome: "Explore", navFleet: "Cabs & Fleet", navStays: "Hotels & Hostels", navTours: "Tour Packages",
      navTrans: "🌐 Live Translator", navAgency: "Agency Portal", navAdmin: "Admin", navLogin: "Login",
      heroBadge: "99yatra.in · Global Direct Travel & Hospitality Network",
      heroTitle: "Book Verified Cabs, Luxury Hotels, Hostels & Tours Directly.",
      heroLead: "Zero middleman markup. Compare real vehicle photos, hotel rooms, backpacker dorms, and day-wise tour itineraries across India & global routes.",
      btnSearch: "Search Now", btnBook: "Book Now", btnDetails: "View Details",
      secCats: "Explore 12 Travel & Hospitality Categories",
      secCatsSub: "From intercity chauffeur cabs and luxury resorts to backpacker hostels, villas, glamping, and wedding fleets.",
      secFeatured: "Featured Vehicles, Hotels, Hostels & Packages",
      secAgencies: "Verified Partner Agencies & Hospitality Brands",
      secEvents: "Upcoming Melas, Festivals & Global Travel Expos",
      ftDesc: "Direct marketplace connecting global travellers with verified local travel agencies, hotels, backpacker hostels, villas, and tour operators.",
      ftCat: "Categories", ftPortals: "Portals & Tools", ftSafety: "24x7 Safety & Support"
    },
    hi: {
      dir: "ltr", speech: "hi-IN", name: "हिन्दी",
      brandSub: "ट्रैवल · होटल · हॉस्टल",
      navHome: "एक्सप्लोर", navFleet: "कैब व गाड़ियां", navStays: "होटल व हॉस्टल", navTours: "टूर पैकेज",
      navTrans: "🌐 लाइव ट्रांसलेटर", navAgency: "एजेंसी पोर्टल", navAdmin: "एडमिन", navLogin: "लॉगिन",
      heroBadge: "99yatra.in · डायरेक्ट ट्रैवल, होटल और हॉस्टल पोर्टल",
      heroTitle: "वेरिफाइड कैब, लग्ज़री होटल, हॉस्टल और टूर सीधे बुक करें।",
      heroLead: "कोई छुपा कमीशन नहीं। असली गाड़ियों की फोटो, होटल रूम, बैकपैकर हॉस्टल बेड और टूर पैकेज की तुलना करें और सीधे एजेंसी से बुक करें।",
      btnSearch: "अभी खोजें", btnBook: "बुक करें", btnDetails: "विवरण देखें",
      secCats: "12 ट्रैवल और हॉस्पिटैलिटी कैटेगरी",
      secCatsSub: "इंटरसिटी कैब, लग्ज़री होटल, बैकपैकर हॉस्टल, विला, तीर्थ यात्रा धर्मशाला और वेडिंग फ्लीट सब एक जगह।",
      secFeatured: "प्रमुख गाड़ियां, होटल, हॉस्टल और टूर पैकेज",
      secAgencies: "वेरिफाइड ट्रैवल एजेंसियां और हॉस्पिटैलिटी पार्टनर",
      secEvents: "आगामी मेले, कुंभ, त्योहार और ट्रैवल एक्सपो",
      ftDesc: "यात्रियों को सीधे वेरिफाइड ट्रैवल एजेंसियों, होटल, हॉस्टल और टूर ऑपरेटर्स से जोड़ने वाला पोर्टल।",
      ftCat: "कैटेगरी", ftPortals: "पोर्टल और टूल्स", ftSafety: "24x7 सुरक्षा व सहायता"
    },
    es: {
      dir: "ltr", speech: "es-ES", name: "Español",
      brandSub: "VIAJES · HOTELES · HOSTALES",
      navHome: "Explorar", navFleet: "Taxis y Flota", navStays: "Hoteles y Hostales", navTours: "Paquetes",
      navTrans: "🌐 Traductor", navAgency: "Portal Agencia", navAdmin: "Admin", navLogin: "Acceso",
      heroBadge: "99yatra.in · Red Global de Viajes y Hospitalidad Directa",
      heroTitle: "Reserva Taxis Verificados, Hoteles, Hostales y Tours Directamente.",
      heroLead: "Sin comisiones ocultas. Compara fotos reales de vehículos, habitaciones, dormitorios de hostal e itinerarios completos.",
      btnSearch: "Buscar Ahora", btnBook: "Reservar", btnDetails: "Ver Detalles",
      secCats: "Explora 12 Categorías de Viaje y Hospitalidad",
      secCatsSub: "Taxis interurbanos, hoteles de lujo, hostales mochileros, villas, retiros y flotas corporativas.",
      secFeatured: "Vehículos, Hoteles, Hostales y Tours Destacados",
      secAgencies: "Agencias Verificadas y Marcas de Hospitalidad",
      secEvents: "Próximos Festivales y Ferias de Viajes",
      ftDesc: "Plataforma directa que conecta viajeros globales con agencias verificadas, hoteles y hostales.",
      ftCat: "Categorías", ftPortals: "Portales", ftSafety: "Seguridad 24x7"
    },
    fr: {
      dir: "ltr", speech: "fr-FR", name: "Français",
      brandSub: "VOYAGES · HÔTELS · AUBERGES",
      navHome: "Explorer", navFleet: "Voitures & Flotte", navStays: "Hôtels & Auberges", navTours: "Circuits",
      navTrans: "🌐 Traducteur", navAgency: "Portail Agence", navAdmin: "Admin", navLogin: "Connexion",
      heroBadge: "99yatra.in · Réseau Mondial de Voyage Direct",
      heroTitle: "Réservez Taxis Vérifiés, Hôtels, Auberges et Circuits en Direct.",
      heroLead: "Zéro commission cachée. Comparez les vraies photos de véhicules, chambres d'hôtel, auberges et circuits.",
      btnSearch: "Rechercher", btnBook: "Réserver", btnDetails: "Détails",
      secCats: "12 Catégories Voyage & Hôtellerie",
      secCatsSub: "Des taxis avec chauffeur aux hôtels de luxe, auberges, villas et flottes événementielles.",
      secFeatured: "Véhicules, Hôtels, Auberges & Circuits Vedettes",
      secAgencies: "Agences Partenaires Vérifiées",
      secEvents: "Festivals & Salons du Voyage",
      ftDesc: "Marché direct reliant les voyageurs aux agences locales vérifiées, hôtels et auberges.",
      ftCat: "Catégories", ftPortals: "Portails", ftSafety: "Sécurité 24/7"
    },
    ar: {
      dir: "rtl", speech: "ar-SA", name: "العربية",
      brandSub: "سفر · فنادق · نُزل",
      navHome: "استكشف", navFleet: "سيارات وأسطول", navStays: "فنادق ونُزل", navTours: "باقات سياحية",
      navTrans: "🌐 مترجم فوري", navAgency: "بوابة الوكالات", navAdmin: "الإدارة", navLogin: "دخول",
      heroBadge: "99yatra.in · شبكة السفر والضيافة المباشرة العالمية",
      heroTitle: "احجز سيارات موثقة وفنادق فاخرة ونُزل ورحلات مباشرة.",
      heroLead: "بدون عمولات خفية. قارن الصور الحقيقية للسيارات والفنادق والنُزل وبرامج الرحلات مباشرة مع الوكالات المعتمدة.",
      btnSearch: "ابحث الآن", btnBook: "احجز الآن", btnDetails: "التفاصيل",
      secCats: "استكشف 12 فئة للسفر والضيافة",
      secCatsSub: "من سيارات الأجرة الفاخرة والفنادق إلى نُزل المسافرين والفلل والرحلات المنظمة.",
      secFeatured: "أبرز السيارات والفنادق والنُزل والباقات",
      secAgencies: "وكالات السفر وشركاء الضيافة الموثقون",
      secEvents: "المهرجانات ومعارض السفر القادمة",
      ftDesc: "منصة عالمية تربط المسافرين مباشرة بوكالات السفر والفنادق والنُزل الموثقة.",
      ftCat: "الفئات", ftPortals: "البوابات", ftSafety: "الأمان والدعم 24/7"
    },
    zh: {
      dir: "ltr", speech: "zh-CN", name: "中文",
      brandSub: "旅行 · 酒店 · 青旅",
      navHome: "探索", navFleet: "专车与车队", navStays: "酒店与青旅", navTours: "旅游套餐",
      navTrans: "🌐 实时翻译", navAgency: "代理商后台", navAdmin: "超级管理", navLogin: "登录",
      heroBadge: "99yatra.in · 全球直连旅行与酒店平台",
      heroTitle: "直接预订认证专车、豪华酒店、青年旅社与精品游。",
      heroLead: "零隐藏佣金。对比真实车辆照片、酒店客房、背包客青旅床位与完整行程，直接联系当地认证机构。",
      btnSearch: "立即搜索", btnBook: "立即预订", btnDetails: "查看详情",
      secCats: "探索 12 大旅行与酒店类别",
      secCatsSub: "涵盖城际专车、奢华酒店、背包客青旅、度假别墅、露营与婚庆商务车队。",
      secFeatured: "精选车辆、酒店、青旅与旅游套餐",
      secAgencies: "认证合作旅行社与酒店品牌",
      secEvents: "即将举行的节日与国际旅游展",
      ftDesc: "直连全球旅客与本地认证旅行社、酒店及青旅的综合旅游平台。",
      ftCat: "类别", ftPortals: "平台入口", ftSafety: "24小时安全支持"
    },
    ja: {
      dir: "ltr", speech: "ja-JP", name: "日本語",
      brandSub: "旅行 · ホテル · ホステル",
      navHome: "探す", navFleet: "車・送迎", navStays: "ホテル・ホステル", navTours: "ツアー",
      navTrans: "🌐 リアルタイム翻訳", navAgency: "代理店ポータル", navAdmin: "管理画面", navLogin: "ログイン",
      heroBadge: "99yatra.in · グローバル直予約トラベルポータル",
      heroTitle: "認証済みタクシー、ホテル、ホステル、ツアーを直接予約。",
      heroLead: "中間マージンゼロ。車両写真、ホテル客室、ドミトリー、ツアー日程を比較して直接予約できます。",
      btnSearch: "今すぐ検索", btnBook: "予約する", btnDetails: "詳細を見る",
      secCats: "12の旅行・ホスピタリティカテゴリー",
      secCatsSub: "送迎車、高級ホテル、バックパッカーホステル、ヴィラ、ツアーまで一括対応。",
      secFeatured: "注目の車両・ホテル・ホステル・ツアー",
      secAgencies: "認証済みパートナー旅行会社",
      secEvents: "今後のイベント・フェスティバル",
      ftDesc: "旅行者と現地の認証済み代理店・ホテル・ホステルを直接つなぐプラットフォーム。",
      ftCat: "カテゴリー", ftPortals: "ポータル", ftSafety: "24時間サポート"
    },
    de: {
      dir: "ltr", speech: "de-DE", name: "Deutsch",
      brandSub: "REISEN · HOTELS · HOSTELS",
      navHome: "Entdecken", navFleet: "Taxis & Flotte", navStays: "Hotels & Hostels", navTours: "Touren",
      navTrans: "🌐 Live-Übersetzer", navAgency: "Agenturportal", navAdmin: "Admin", navLogin: "Login",
      heroBadge: "99yatra.in · Globales Direktreise- & Hotelportal",
      heroTitle: "Verifizierte Taxis, Luxushotels, Hostels & Touren direkt buchen.",
      heroLead: "Keine versteckten Gebühren. Vergleichen Sie echte Fahrzeugfotos, Hotelzimmer, Hostelbetten und Tourpläne.",
      btnSearch: "Suchen", btnBook: "Jetzt buchen", btnDetails: "Details",
      secCats: "12 Reise- & Gastgewerbe-Kategorien",
      secCatsSub: "Von Fernfahrten und Luxushotels bis zu Backpacker-Hostels, Villen und Firmenflotten.",
      secFeatured: "Beliebte Fahrzeuge, Hotels, Hostels & Touren",
      secAgencies: "Verifizierte Partneragenturen",
      secEvents: "Kommende Festivals & Reisemessen",
      ftDesc: "Direkter Marktplatz für verifizierte Reiseagenturen, Hotels, Hostels und Fahrer.",
      ftCat: "Kategorien", ftPortals: "Portale", ftSafety: "24/7 Sicherheit"
    },
    pt: {
      dir: "ltr", speech: "pt-BR", name: "Português",
      brandSub: "VIAGENS · HOTÉIS · HOSTELS",
      navHome: "Explorar", navFleet: "Carros & Frota", navStays: "Hotéis & Hostels", navTours: "Pacotes",
      navTrans: "🌐 Tradutor ao Vivo", navAgency: "Portal Agência", navAdmin: "Admin", navLogin: "Entrar",
      heroBadge: "99yatra.in · Rede Global de Viagens e Hospedagem Direta",
      heroTitle: "Reserve Táxis Verificados, Hotéis, Hostels e Passeios Direto.",
      heroLead: "Zero taxas ocultas. Compare fotos reais de veículos, quartos de hotel, hostels e roteiros completos.",
      btnSearch: "Buscar Agora", btnBook: "Reservar", btnDetails: "Ver Detalhes",
      secCats: "Explore 12 Categorias de Viagem e Hospitalidade",
      secCatsSub: "Carros com motorista, hotéis de luxo, hostels mochileiros, vilas e frotas executivas.",
      secFeatured: "Destaques em Veículos, Hotéis, Hostels e Tours",
      secAgencies: "Agências e Parceiros Verificados",
      secEvents: "Próximos Festivais e Feiras",
      ftDesc: "Marketplace direto conectando viajantes a agências verificadas, hotéis e hostels.",
      ftCat: "Categorias", ftPortals: "Portais", ftSafety: "Suporte 24h"
    },
    ru: {
      dir: "ltr", speech: "ru-RU", name: "Русский",
      brandSub: "ТУРЫ · ОТЕЛИ · ХОСТЕЛЫ",
      navHome: "Обзор", navFleet: "Такси и Авто", navStays: "Отели и Хостелы", navTours: "Туры",
      navTrans: "🌐 Переводчик", navAgency: "Агентствам", navAdmin: "Админ", navLogin: "Вход",
      heroBadge: "99yatra.in · Глобальный Портал Путешествий и Отелей",
      heroTitle: "Бронируйте Проверенные Авто, Отели, Хостелы и Туры Напрямую.",
      heroLead: "Без скрытых комиссий. Реальные фото автомобилей, отелей, хостелов и маршрутов напрямую от проверенных партнеров.",
      btnSearch: "Найти", btnBook: "Бронировать", btnDetails: "Подробнее",
      secCats: "12 Категорий Путешествий и Гостеприимства",
      secCatsSub: "Междугородние авто, отели, хостелы для бэкпекеров, виллы, глэмпинг и бизнес-флот.",
      secFeatured: "Популярные Авто, Отели, Хостелы и Туры",
      secAgencies: "Проверенные Агентства и Партнеры",
      secEvents: "Ближайшие Фестивали и Выставки",
      ftDesc: "Прямая платформа для бронирования проверенных агентств, отелей и хостелов.",
      ftCat: "Категории", ftPortals: "Порталы", ftSafety: "Поддержка 24/7"
    },
    bn: {"dir": "ltr", "speech": "bn-IN", "name": "বাংলা", "brandSub": "ভ্রমণ · হোটেল · হোস্টেল", "navHome": "ঘুরে দেখুন", "navFleet": "ক্যাব ও গাড়ি", "navStays": "হোটেল ও হোস্টেল", "navTours": "ট্যুর প্যাকেজ", "navTrans": "🌐 লাইভ অনুবাদক", "navAgency": "এজেন্সি পোর্টাল", "navAdmin": "অ্যাডমিন", "navLogin": "লগইন", "heroBadge": "99yatra.in · বিশ্বব্যাপী সরাসরি ভ্রমণ ও আতিথেয়তা নেটওয়ার্ক", "heroTitle": "যাচাই করা ক্যাব, বিলাসবহুল হোটেল, হোস্টেল ও ট্যুর সরাসরি বুক করুন।", "heroLead": "কোনো মধ্যস্থতাকারীর বাড়তি দাম নেই। আসল গাড়ির ছবি, হোটেলের ঘর, ব্যাকপ্যাকার ডর্ম আর দিনভিত্তিক ট্যুর পরিকল্পনা তুলনা করুন।", "btnSearch": "এখনই খুঁজুন", "btnBook": "এখনই বুক করুন", "btnDetails": "বিস্তারিত দেখুন", "secCats": "ভ্রমণ ও আতিথেয়তার বিভাগগুলি দেখুন", "secCatsSub": "শহরের মধ্যে ক্যাব ও বিলাসবহুল রিসর্ট থেকে ব্যাকপ্যাকার হোস্টেল, ভিলা, ক্যাম্পিং ও বিয়ের গাড়ি পর্যন্ত।", "secFeatured": "বাছাই করা গাড়ি, হোটেল, হোস্টেল ও প্যাকেজ", "secAgencies": "যাচাই করা পার্টনার এজেন্সি ও আতিথেয়তা ব্র্যান্ড", "secEvents": "আসন্ন মেলা, উৎসব ও ভ্রমণ প্রদর্শনী", "ftDesc": "বিশ্বের পর্যটকদের যাচাই করা স্থানীয় ট্রাভেল এজেন্সি, হোটেল, হোস্টেল, ভিলা ও ট্যুর অপারেটরের সঙ্গে সরাসরি যুক্ত করার বাজার।", "ftCat": "বিভাগ", "ftPortals": "পোর্টাল ও টুল", "ftSafety": "২৪x৭ নিরাপত্তা ও সহায়তা", "navPlanner": "ট্রিপ প্ল্যানার", "navCart": "ট্রিপ কার্ট", "navJobs": "চাকরি", "navNet": "নেটওয়ার্ক"},
    ur: {"dir": "rtl", "speech": "ur-IN", "name": "اردو", "brandSub": "سفر · ہوٹل · ہاسٹل", "navHome": "دریافت کریں", "navFleet": "کیب اور گاڑیاں", "navStays": "ہوٹل اور ہاسٹل", "navTours": "ٹور پیکج", "navTrans": "🌐 لائیو مترجم", "navAgency": "ایجنسی پورٹل", "navAdmin": "ایڈمن", "navLogin": "لاگ ان", "heroBadge": "99yatra.in · عالمی براہِ راست سفر اور مہمان نوازی نیٹ ورک", "heroTitle": "تصدیق شدہ کیب، شاندار ہوٹل، ہاسٹل اور ٹور براہِ راست بک کریں۔", "heroLead": "کوئی بیچ کا اضافی منافع نہیں۔ گاڑیوں کی اصل تصاویر، ہوٹل کے کمرے، ہاسٹل کے بستر اور دن بہ دن ٹور پلان کا موازنہ کریں۔", "btnSearch": "ابھی تلاش کریں", "btnBook": "ابھی بک کریں", "btnDetails": "تفصیل دیکھیں", "secCats": "سفر اور مہمان نوازی کی اقسام دیکھیں", "secCatsSub": "شہروں کے بیچ کیب اور شاندار ریزورٹ سے لے کر ہاسٹل، ولا، کیمپنگ اور شادی کی گاڑیوں تک۔", "secFeatured": "منتخب گاڑیاں، ہوٹل، ہاسٹل اور پیکج", "secAgencies": "تصدیق شدہ پارٹنر ایجنسیاں اور مہمان نوازی برانڈ", "secEvents": "آنے والے میلے، تہوار اور سفری نمائشیں", "ftDesc": "دنیا بھر کے مسافروں کو تصدیق شدہ مقامی ٹریول ایجنسیوں، ہوٹلوں، ہاسٹلوں، ولاز اور ٹور آپریٹروں سے براہِ راست جوڑنے والا بازار۔", "ftCat": "اقسام", "ftPortals": "پورٹل اور ٹولز", "ftSafety": "24x7 حفاظت اور مدد", "navPlanner": "ٹرپ پلانر", "navCart": "ٹرپ کارٹ", "navJobs": "نوکریاں", "navNet": "نیٹ ورک"},
    id: {"dir": "ltr", "speech": "id-ID", "name": "Bahasa Indonesia", "brandSub": "PERJALANAN · HOTEL · HOSTEL", "navHome": "Jelajahi", "navFleet": "Taksi & Armada", "navStays": "Hotel & Hostel", "navTours": "Paket Tur", "navTrans": "🌐 Penerjemah Langsung", "navAgency": "Portal Agen", "navAdmin": "Admin", "navLogin": "Masuk", "heroBadge": "99yatra.in · Jaringan Perjalanan & Perhotelan Langsung Global", "heroTitle": "Pesan Taksi Terverifikasi, Hotel Mewah, Hostel & Tur Secara Langsung.", "heroLead": "Tanpa markup perantara. Bandingkan foto kendaraan asli, kamar hotel, kamar asrama backpacker, dan rencana tur harian.", "btnSearch": "Cari Sekarang", "btnBook": "Pesan Sekarang", "btnDetails": "Lihat Detail", "secCats": "Jelajahi Kategori Perjalanan & Perhotelan", "secCatsSub": "Dari taksi antarkota dan resor mewah hingga hostel backpacker, vila, glamping, dan armada pernikahan.", "secFeatured": "Kendaraan, Hotel, Hostel & Paket Pilihan", "secAgencies": "Agen Mitra & Merek Perhotelan Terverifikasi", "secEvents": "Festival, Pameran & Expo Perjalanan Mendatang", "ftDesc": "Pasar langsung yang menghubungkan wisatawan global dengan agen perjalanan lokal, hotel, hostel, vila, dan operator tur terverifikasi.", "ftCat": "Kategori", "ftPortals": "Portal & Alat", "ftSafety": "Keamanan & Bantuan 24x7", "navPlanner": "Perencana Perjalanan", "navCart": "Keranjang Perjalanan", "navJobs": "Lowongan", "navNet": "Jaringan"},
    mr: {"dir": "ltr", "speech": "mr-IN", "name": "मराठी", "brandSub": "प्रवास · हॉटेल · हॉस्टेल", "navHome": "शोधा", "navFleet": "कॅब आणि गाड्या", "navStays": "हॉटेल आणि हॉस्टेल", "navTours": "टूर पॅकेज", "navTrans": "🌐 थेट भाषांतर", "navAgency": "एजन्सी पोर्टल", "navAdmin": "ॲडमिन", "navLogin": "लॉगिन", "heroBadge": "99yatra.in · जागतिक थेट प्रवास आणि आदरातिथ्य नेटवर्क", "heroTitle": "पडताळलेल्या कॅब, आलिशान हॉटेल, हॉस्टेल आणि टूर थेट बुक करा.", "heroLead": "मधल्या दलालाचा जादा दर नाही. गाड्यांचे खरे फोटो, हॉटेलच्या खोल्या, बॅकपॅकर डॉर्म आणि दिवसवार टूर योजना यांची तुलना करा.", "btnSearch": "आता शोधा", "btnBook": "आता बुक करा", "btnDetails": "तपशील पहा", "secCats": "प्रवास आणि आदरातिथ्याचे प्रकार पहा", "secCatsSub": "शहरांतर्गत कॅब आणि आलिशान रिसॉर्टपासून बॅकपॅकर हॉस्टेल, व्हिला, कॅम्पिंग आणि लग्नाच्या गाड्यांपर्यंत.", "secFeatured": "निवडक गाड्या, हॉटेल, हॉस्टेल आणि पॅकेज", "secAgencies": "पडताळलेल्या भागीदार एजन्सी आणि आदरातिथ्य ब्रँड", "secEvents": "येणाऱ्या जत्रा, सण आणि प्रवास प्रदर्शने", "ftDesc": "जगभरातील प्रवाशांना पडताळलेल्या स्थानिक ट्रॅव्हल एजन्सी, हॉटेल, हॉस्टेल, व्हिला आणि टूर ऑपरेटरशी थेट जोडणारी बाजारपेठ.", "ftCat": "प्रकार", "ftPortals": "पोर्टल आणि साधने", "ftSafety": "२४x७ सुरक्षा आणि मदत", "navPlanner": "ट्रिप प्लॅनर", "navCart": "ट्रिप कार्ट", "navJobs": "नोकऱ्या", "navNet": "नेटवर्क"},
    te: {"dir": "ltr", "speech": "te-IN", "name": "తెలుగు", "brandSub": "ప్రయాణం · హోటళ్లు · హాస్టళ్లు", "navHome": "అన్వేషించండి", "navFleet": "క్యాబ్‌లు & వాహనాలు", "navStays": "హోటళ్లు & హాస్టళ్లు", "navTours": "టూర్ ప్యాకేజీలు", "navTrans": "🌐 లైవ్ అనువాదకుడు", "navAgency": "ఏజెన్సీ పోర్టల్", "navAdmin": "అడ్మిన్", "navLogin": "లాగిన్", "heroBadge": "99yatra.in · ప్రపంచ ప్రత్యక్ష ప్రయాణ & ఆతిథ్య నెట్‌వర్క్", "heroTitle": "ధృవీకరించిన క్యాబ్‌లు, విలాసవంతమైన హోటళ్లు, హాస్టళ్లు & టూర్లను నేరుగా బుక్ చేయండి.", "heroLead": "మధ్యవర్తి అదనపు ధర లేదు. అసలు వాహన ఫోటోలు, హోటల్ గదులు, బ్యాక్‌ప్యాకర్ డార్మ్‌లు, రోజువారీ టూర్ ప్రణాళికలను పోల్చండి.", "btnSearch": "ఇప్పుడే వెతకండి", "btnBook": "ఇప్పుడే బుక్ చేయండి", "btnDetails": "వివరాలు చూడండి", "secCats": "ప్రయాణ & ఆతిథ్య విభాగాలను చూడండి", "secCatsSub": "నగరాల మధ్య క్యాబ్‌లు, విలాస రిసార్ట్‌ల నుండి బ్యాక్‌ప్యాకర్ హాస్టళ్లు, విల్లాలు, క్యాంపింగ్, పెళ్లి వాహనాల వరకు.", "secFeatured": "ఎంపిక చేసిన వాహనాలు, హోటళ్లు, హాస్టళ్లు & ప్యాకేజీలు", "secAgencies": "ధృవీకరించిన భాగస్వామి ఏజెన్సీలు & ఆతిథ్య బ్రాండ్లు", "secEvents": "రాబోయే జాతరలు, పండుగలు & ప్రయాణ ప్రదర్శనలు", "ftDesc": "ప్రపంచ యాత్రికులను ధృవీకరించిన స్థానిక ట్రావెల్ ఏజెన్సీలు, హోటళ్లు, హాస్టళ్లు, విల్లాలు, టూర్ ఆపరేటర్లతో నేరుగా కలిపే మార్కెట్.", "ftCat": "విభాగాలు", "ftPortals": "పోర్టల్స్ & టూల్స్", "ftSafety": "24x7 భద్రత & సహాయం", "navPlanner": "ట్రిప్ ప్లానర్", "navCart": "ట్రిప్ కార్ట్", "navJobs": "ఉద్యోగాలు", "navNet": "నెట్‌వర్క్"},
    tr: {"dir": "ltr", "speech": "tr-TR", "name": "Türkçe", "brandSub": "SEYAHAT · OTEL · HOSTEL", "navHome": "Keşfet", "navFleet": "Taksi & Araçlar", "navStays": "Otel & Hostel", "navTours": "Tur Paketleri", "navTrans": "🌐 Canlı Çevirmen", "navAgency": "Acente Portalı", "navAdmin": "Yönetici", "navLogin": "Giriş", "heroBadge": "99yatra.in · Küresel Doğrudan Seyahat ve Konaklama Ağı", "heroTitle": "Doğrulanmış Taksi, Lüks Otel, Hostel ve Turları Doğrudan Rezerve Edin.", "heroLead": "Aracı kârı yok. Gerçek araç fotoğraflarını, otel odalarını, hostel yataklarını ve günlük tur planlarını karşılaştırın.", "btnSearch": "Şimdi Ara", "btnBook": "Şimdi Rezerve Et", "btnDetails": "Ayrıntıları Gör", "secCats": "Seyahat ve Konaklama Kategorilerini Keşfedin", "secCatsSub": "Şehirlerarası şoförlü taksilerden lüks tatil köylerine, hostellerden villalara, glamping ve düğün araçlarına kadar.", "secFeatured": "Öne Çıkan Araçlar, Oteller, Hosteller ve Paketler", "secAgencies": "Doğrulanmış Ortak Acenteler ve Konaklama Markaları", "secEvents": "Yaklaşan Festivaller, Panayırlar ve Seyahat Fuarları", "ftDesc": "Dünyanın dört bir yanındaki gezginleri doğrulanmış yerel seyahat acenteleri, oteller, hosteller, villalar ve tur operatörleriyle doğrudan buluşturan pazar yeri.", "ftCat": "Kategoriler", "ftPortals": "Portallar ve Araçlar", "ftSafety": "7/24 Güvenlik ve Destek", "navPlanner": "Gezi Planlayıcı", "navCart": "Gezi Sepeti", "navJobs": "İş İlanları", "navNet": "Ağ"},
    ta: {"dir": "ltr", "speech": "ta-IN", "name": "தமிழ்", "brandSub": "பயணம் · ஹோட்டல் · ஹாஸ்டல்", "navHome": "ஆராயுங்கள்", "navFleet": "கேப் & வாகனங்கள்", "navStays": "ஹோட்டல் & ஹாஸ்டல்", "navTours": "சுற்றுலா பேக்கேஜ்", "navTrans": "🌐 நேரடி மொழிபெயர்ப்பு", "navAgency": "ஏஜென்சி போர்டல்", "navAdmin": "நிர்வாகி", "navLogin": "உள்நுழை", "heroBadge": "99yatra.in · உலகளாவிய நேரடி பயண & விருந்தோம்பல் நெட்வொர்க்", "heroTitle": "சரிபார்க்கப்பட்ட கேப், சொகுசு ஹோட்டல், ஹாஸ்டல் & சுற்றுலாக்களை நேரடியாக முன்பதிவு செய்யுங்கள்.", "heroLead": "இடைத்தரகர் கூடுதல் விலை இல்லை. உண்மையான வாகனப் படங்கள், ஹோட்டல் அறைகள், பேக்பேக்கர் தங்குமிடங்கள், நாள்வாரி சுற்றுலா திட்டங்களை ஒப்பிடுங்கள்.", "btnSearch": "இப்போது தேடு", "btnBook": "இப்போது முன்பதிவு", "btnDetails": "விவரங்கள்", "secCats": "பயண & விருந்தோம்பல் பிரிவுகளை ஆராயுங்கள்", "secCatsSub": "நகரங்களுக்கு இடையிலான கேப், சொகுசு ரிசார்ட் முதல் ஹாஸ்டல், வில்லா, முகாம், திருமண வாகனங்கள் வரை.", "secFeatured": "சிறப்பு வாகனங்கள், ஹோட்டல்கள், ஹாஸ்டல்கள் & பேக்கேஜ்கள்", "secAgencies": "சரிபார்க்கப்பட்ட கூட்டாளர் ஏஜென்சிகள் & விருந்தோம்பல் பிராண்டுகள்", "secEvents": "வரவிருக்கும் திருவிழாக்கள், மேளாக்கள் & பயணக் கண்காட்சிகள்", "ftDesc": "உலகப் பயணிகளை சரிபார்க்கப்பட்ட உள்ளூர் டிராவல் ஏஜென்சிகள், ஹோட்டல்கள், ஹாஸ்டல்கள், வில்லாக்கள், சுற்றுலா நடத்துநர்களுடன் நேரடியாக இணைக்கும் சந்தை.", "ftCat": "பிரிவுகள்", "ftPortals": "போர்டல்கள் & கருவிகள்", "ftSafety": "24x7 பாதுகாப்பு & உதவி", "navPlanner": "பயணத் திட்டம்", "navCart": "பயணக் கூடை", "navJobs": "வேலைகள்", "navNet": "நெட்வொர்க்"},
    vi: {"dir": "ltr", "speech": "vi-VN", "name": "Tiếng Việt", "brandSub": "DU LỊCH · KHÁCH SẠN · HOSTEL", "navHome": "Khám phá", "navFleet": "Taxi & Xe", "navStays": "Khách sạn & Hostel", "navTours": "Gói tour", "navTrans": "🌐 Phiên dịch trực tiếp", "navAgency": "Cổng đại lý", "navAdmin": "Quản trị", "navLogin": "Đăng nhập", "heroBadge": "99yatra.in · Mạng lưới Du lịch & Lưu trú Trực tiếp Toàn cầu", "heroTitle": "Đặt trực tiếp taxi đã xác minh, khách sạn cao cấp, hostel và tour.", "heroLead": "Không qua trung gian. So sánh ảnh xe thật, phòng khách sạn, giường hostel và lịch trình tour theo ngày.", "btnSearch": "Tìm ngay", "btnBook": "Đặt ngay", "btnDetails": "Xem chi tiết", "secCats": "Khám phá các danh mục du lịch & lưu trú", "secCatsSub": "Từ taxi liên tỉnh có tài xế và khu nghỉ dưỡng cao cấp đến hostel, biệt thự, cắm trại và xe cưới.", "secFeatured": "Xe, khách sạn, hostel & gói tour nổi bật", "secAgencies": "Đại lý đối tác & thương hiệu lưu trú đã xác minh", "secEvents": "Lễ hội, hội chợ & triển lãm du lịch sắp diễn ra", "ftDesc": "Chợ trực tiếp kết nối du khách toàn cầu với đại lý du lịch địa phương, khách sạn, hostel, biệt thự và nhà điều hành tour đã xác minh.", "ftCat": "Danh mục", "ftPortals": "Cổng & Công cụ", "ftSafety": "An toàn & Hỗ trợ 24/7", "navPlanner": "Lập kế hoạch", "navCart": "Giỏ chuyến đi", "navJobs": "Việc làm", "navNet": "Mạng lưới"},
    ko: {"dir": "ltr", "speech": "ko-KR", "name": "한국어", "brandSub": "여행 · 호텔 · 호스텔", "navHome": "둘러보기", "navFleet": "택시 & 차량", "navStays": "호텔 & 호스텔", "navTours": "투어 패키지", "navTrans": "🌐 실시간 번역", "navAgency": "여행사 포털", "navAdmin": "관리자", "navLogin": "로그인", "heroBadge": "99yatra.in · 글로벌 직거래 여행·숙박 네트워크", "heroTitle": "검증된 택시, 럭셔리 호텔, 호스텔과 투어를 직접 예약하세요.", "heroLead": "중개 수수료 없음. 실제 차량 사진, 호텔 객실, 호스텔 도미토리, 일별 투어 일정을 비교하세요.", "btnSearch": "지금 검색", "btnBook": "지금 예약", "btnDetails": "자세히 보기", "secCats": "여행·숙박 카테고리 둘러보기", "secCatsSub": "도시 간 기사 포함 택시와 럭셔리 리조트부터 호스텔, 빌라, 글램핑, 웨딩 차량까지.", "secFeatured": "추천 차량, 호텔, 호스텔 & 패키지", "secAgencies": "검증된 파트너 여행사 & 숙박 브랜드", "secEvents": "다가오는 축제, 박람회 & 여행 엑스포", "ftDesc": "전 세계 여행자를 검증된 현지 여행사, 호텔, 호스텔, 빌라, 투어 운영사와 직접 연결하는 마켓플레이스.", "ftCat": "카테고리", "ftPortals": "포털 & 도구", "ftSafety": "24시간 안전 & 지원", "navPlanner": "여행 플래너", "navCart": "여행 장바구니", "navJobs": "채용", "navNet": "네트워크"},
    it: {"dir": "ltr", "speech": "it-IT", "name": "Italiano", "brandSub": "VIAGGI · HOTEL · OSTELLI", "navHome": "Esplora", "navFleet": "Taxi & Flotta", "navStays": "Hotel & Ostelli", "navTours": "Pacchetti tour", "navTrans": "🌐 Traduttore live", "navAgency": "Portale agenzie", "navAdmin": "Admin", "navLogin": "Accedi", "heroBadge": "99yatra.in · Rete globale diretta di viaggi e ospitalità", "heroTitle": "Prenota direttamente taxi verificati, hotel di lusso, ostelli e tour.", "heroLead": "Nessun ricarico di intermediari. Confronta foto reali dei veicoli, camere d'hotel, dormitori per backpacker e itinerari giorno per giorno.", "btnSearch": "Cerca ora", "btnBook": "Prenota ora", "btnDetails": "Vedi dettagli", "secCats": "Esplora le categorie di viaggio e ospitalità", "secCatsSub": "Dai taxi con autista tra città e resort di lusso a ostelli, ville, glamping e auto per matrimoni.", "secFeatured": "Veicoli, hotel, ostelli e pacchetti in evidenza", "secAgencies": "Agenzie partner e marchi di ospitalità verificati", "secEvents": "Prossime fiere, festival ed expo di viaggio", "ftDesc": "Mercato diretto che collega viaggiatori di tutto il mondo con agenzie di viaggio locali, hotel, ostelli, ville e tour operator verificati.", "ftCat": "Categorie", "ftPortals": "Portali e strumenti", "ftSafety": "Sicurezza e assistenza 24/7", "navPlanner": "Pianifica viaggio", "navCart": "Carrello viaggio", "navJobs": "Lavoro", "navNet": "Rete"},
  };

  const CURR = {
    INR: { sym: "₹", rate: 1 },
    USD: { sym: "$", rate: 0.0119 },
    EUR: { sym: "€", rate: 0.011 },
    AED: { sym: "د.إ ", rate: 0.0437 }
  };
  const CSYM = { INR: "₹", USD: "$", EUR: "€", GBP: "£", AED: "د.إ ", SAR: "﷼ ", QAR: "QR ", SGD: "S$", MYR: "RM ", THB: "฿", IDR: "Rp ", AUD: "A$", CAD: "C$", JPY: "¥", NPR: "रू ", LKR: "Rs ", BDT: "৳", CHF: "CHF ", CNY: "¥", KRW: "₩" };
  const FLAG = c => String(c || "").toUpperCase().replace(/./g, ch => String.fromCodePoint(127397 + ch.charCodeAt(0)));

  const CATEGORIES = [
    { id: "all", ic: "✨", name: "All 12 Services", sub: "Everything" },
    { id: "cabs", ic: "🚖", name: "Cabs & Intercity", sub: "AC Chauffeur" },
    { id: "hotels", ic: "🏨", name: "Luxury Hotels", sub: "3★ to 5★ Suites" },
    { id: "hostels", ic: "🎒", name: "Backpacker Hostels", sub: "Dorms & Co-Live" },
    { id: "villas", ic: "🏡", name: "Villas & Homestays", sub: "Pool & Family" },
    { id: "tours", ic: "🧳", name: "Tour Packages", sub: "Day-Wise Plans" },
    { id: "buses", ic: "🚌", name: "Bus & Shared Seats", sub: "Volvo & Tempo" },
    { id: "selfdrive", ic: "🚗", name: "Self-Drive Cars", sub: "Drive Yourself" },
    { id: "bikes", ic: "🏍️", name: "Bikes & Scooters", sub: "2-Wheeler Rent" },
    { id: "drivers", ic: "🧑‍✈️", name: "Driver-on-Hire", sub: "For Your Car" },
    { id: "dharamshala", ic: "🛕", name: "Pilgrimage Stays", sub: "Dharamshala" },
    { id: "adventure", ic: "⛺", name: "Glamping & Camps", sub: "Nature & Desert" },
    { id: "corporate", ic: "💍", name: "Corporate & Wedding", sub: "Luxury Fleet" },
    { id: "food", ic: "🍽️", name: "Restaurants & Dhabas", sub: "Menu & Table" }
  ];

  const PHRASEBOOK = {
    cab: [
      { en: "Please take me to the hotel.", hi: "Kripya mujhe hotel le chaliye.", es: "Por favor lléveme al hotel.", fr: "Emmenez-moi à l'hôtel s'il vous plaît.", ar: "من فضلك خذني إلى الفندق.", zh: "请带我去酒店。", ja: "ホテルまでお願いします。", de: "Bitte bringen Sie mich zum Hotel.", pt: "Por favor leve-me ao hotel.", ru: "Пожалуйста, отвезите меня в отель." },
      { en: "Please turn on the AC.", hi: "Kripya AC chalu kar dijiye.", es: "Por favor encienda el aire acondicionado.", fr: "Allumez la climatisation s'il vous plaît.", ar: "يرجى تشغيل التكييف.", zh: "请打开空调。", ja: "エアコンをつけてください。", de: "Bitte schalten Sie die Klimaanlage ein.", pt: "Por favor ligue o ar condicionado.", ru: "Пожалуйста, включите кондиционер." },
      { en: "How far is the airport?", hi: "Airport kitni door hai?", es: "¿Qué tan lejos está el aeropuerto?", fr: "À quelle distance est l'aéroport ?", ar: "كم يبعد المطار؟", zh: "机场有多远？", ja: "空港までどのくらいですか？", de: "Wie weit ist der Flughafen?", pt: "Qual a distância até o aeroporto?", ru: "Как далеко аэропорт?" },
      { en: "Here is my 4-digit Trip PIN.", hi: "Yeh mera 4-digit Trip PIN hai.", es: "Aquí está mi PIN de viaje de 4 dígitos.", fr: "Voici mon code PIN de trajet.", ar: "هذا هو رمز الرحلة المكون من 4 أرقام.", zh: "这是我的4位行程PIN码。", ja: "これが4桁の乗車PINです。", de: "Hier ist meine 4-stellige Fahrt-PIN.", pt: "Aqui está meu PIN de viagem.", ru: "Вот мой 4-значный ПИН-код поездки." }
    ],
    hotel: [
      { en: "I have a reservation on 99yatra.in.", hi: "Meri booking 99yatra.in par hai.", es: "Tengo una reserva en 99yatra.in.", fr: "J'ai une réservation sur 99yatra.in.", ar: "لدي حجز عبر 99yatra.in.", zh: "我在99yatra.in上有预订。", ja: "99yatra.inで予約しています。", de: "Ich habe eine Reservierung auf 99yatra.in.", pt: "Tenho uma reserva no 99yatra.in.", ru: "У меня бронь на 99yatra.in." },
      { en: "What is the Wi-Fi password?", hi: "Wi-Fi ka password kya hai?", es: "¿Cuál es la contraseña del Wi-Fi?", fr: "Quel est le mot de passe Wi-Fi ?", ar: "ما هي كلمة مرور الواي فاي؟", zh: "Wi-Fi密码是多少？", ja: "Wi-Fiのパスワードは何ですか？", de: "Wie lautet das WLAN-Passwort?", pt: "Qual é a senha do Wi-Fi?", ru: "Какой пароль от Wi-Fi?" },
      { en: "Is early check-in available?", hi: "Kya early check-in mil sakta hai?", es: "¿Es posible hacer check-in temprano?", fr: "Un enregistrement anticipé est-il possible ?", ar: "هل يتوفر تسجيل الوصول المبكر؟", zh: "可以提前办理入住吗？", ja: "アーリーチェックインは可能ですか？", de: "Ist ein früher Check-in möglich?", pt: "É possível fazer check-in antecipado?", ru: "Возможен ли ранний заезд?" },
      { en: "Do you have a female-only hostel dorm?", hi: "Kya female-only hostel dorm available hai?", es: "¿Tienen dormitorio solo para mujeres?", fr: "Avez-vous un dortoir réservé aux femmes ?", ar: "هل يوجد سكن مخصص للنساء فقط؟", zh: "你们有女生专用青旅宿舍吗？", ja: "女性専用ドミトリーはありますか？", de: "Haben Sie einen Schlafsaal nur für Frauen?", pt: "Vocês têm dormitório feminino?", ru: "У вас есть женский номер в хостеле?" }
    ],
    food: [
      { en: "Pure vegetarian food, please.", hi: "Kripya shuddh shakahari khana dijiye.", es: "Comida vegetariana pura, por favor.", fr: "Nourriture végétarienne pure, s'il vous plaît.", ar: "طعام نباتي نقي من فضلك.", zh: "请给我纯素食。", ja: "ベジタリアン料理をお願いします。", de: "Bitte rein vegetarisches Essen.", pt: "Comida vegetariana pura, por favor.", ru: "Чисто вегетарианскую еду, пожалуйста." },
      { en: "Please make it less spicy.", hi: "Kripya kam mirch wala banaiye.", es: "Por favor hágalo menos picante.", fr: "Moins épicé s'il vous plaît.", ar: "يرجى جعله أقل حرارة.", zh: "请少放辣。", ja: "辛さを控えめにしてください。", de: "Bitte weniger scharf.", pt: "Por favor faça menos picante.", ru: "Сделайте, пожалуйста, менее острым." },
      { en: "Can I pay via UPI or Card?", hi: "Kya main UPI ya card se pay kar sakta hoon?", es: "¿Puedo pagar con UPI o tarjeta?", fr: "Puis-je payer par UPI ou carte ?", ar: "هل يمكنني الدفع عبر UPI أو البطاقة؟", zh: "我可以用UPI或刷卡支付吗？", ja: "UPIまたはカードで支払えますか？", de: "Kann ich per UPI oder Karte zahlen?", pt: "Posso pagar com UPI ou cartão?", ru: "Можно оплатить через UPI или картой?" }
    ],
    emergency: [
      { en: "I need urgent help!", hi: "Mujhe turant madad chahiye!", es: "¡Necesito ayuda urgente!", fr: "J'ai besoin d'aide d'urgence !", ar: "أحتاج إلى مساعدة عاجلة!", zh: "我需要紧急帮助！", ja: "至急助けが必要です！", de: "Ich brauche dringend Hilfe!", pt: "Preciso de ajuda urgente!", ru: "Мне срочно нужна помощь!" },
      { en: "Please call the police (112).", hi: "Kripya police (112) ko call karein.", es: "Por favor llame a la policía (112).", fr: "Appelez la police (112) s'il vous plaît.", ar: "يرجى الاتصال بالشرطة (112).", zh: "请拨打报警电话(112)。", ja: "警察(112)を呼んでください。", de: "Bitte rufen Sie die Polizei (112).", pt: "Por favor ligue para a polícia (112).", ru: "Пожалуйста, вызовите полицию (112)." },
      { en: "Where is the nearest hospital?", hi: "Sabse paas ka hospital kahan hai?", es: "¿Dónde está el hospital más cercano?", fr: "Où est l'hôpital le plus proche ?", ar: "أين أقرب مستشفى؟", zh: "最近的医院在哪里？", ja: "一番近い病院はどこですか？", de: "Wo ist das nächste Krankenhaus?", pt: "Onde fica o hospital mais próximo?", ru: "Где ближайшая больница?" }
    ]
  };

  /* ===================== 3. LIVE DATA FROM 99yatra SERVER (api.php) ===================== */
  // Photos: a listing's own photo when the partner uploaded one, otherwise a category photo.
  const PH = {
    cabs: "https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?auto=format&fit=crop&w=900&q=80",
    buses: "https://images.unsplash.com/photo-1544620347-c4fd4a3d5957?auto=format&fit=crop&w=900&q=80",
    selfdrive: "https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=900&q=80",
    bikes: "https://images.unsplash.com/photo-1558981806-ec527fa84c39?auto=format&fit=crop&w=900&q=80",
    drivers: "https://images.unsplash.com/photo-1449965408869-eaa3f722e40d?auto=format&fit=crop&w=900&q=80",
    corporate: "https://images.unsplash.com/photo-1563720223185-11003d516935?auto=format&fit=crop&w=900&q=80",
    hotels: "https://images.unsplash.com/photo-1566073771259-6a8506099945?auto=format&fit=crop&w=900&q=80",
    hostels: "https://images.unsplash.com/photo-1555854877-bab0e564b8d5?auto=format&fit=crop&w=900&q=80",
    villas: "https://images.unsplash.com/photo-1613977257363-707ba9348227?auto=format&fit=crop&w=900&q=80",
    dharamshala: "https://images.unsplash.com/photo-1596394516093-501ba68a0ba6?auto=format&fit=crop&w=900&q=80",
    adventure: "https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?auto=format&fit=crop&w=900&q=80",
    tours: "https://images.unsplash.com/photo-1524492412937-b28074a5d7da?auto=format&fit=crop&w=900&q=80"
  };
  const SVC2CAT = { cab: "cabs", bus: "buses", self_drive: "selfdrive", bike_rent: "bikes", bike_ride: "bikes", driver_hire: "drivers" };
  const KIND2CAT = { hotel: "hotels", resort: "hotels", guesthouse: "hotels", hostel: "hostels", homestay: "villas", home: "villas", villa: "villas", private_room: "villas", dharamshala: "dharamshala", camp: "adventure" };
  const FLEET = ["cabs", "buses", "selfdrive", "bikes", "drivers", "corporate"], STAYS = ["hotels", "hostels", "villas", "dharamshala", "adventure"];

  async function api(a, qs, body) {
    const r = await fetch("api.php?a=" + a + (qs ? "&" + new URLSearchParams(qs) : ""), { credentials: "same-origin", method: body ? "POST" : "GET", headers: body ? { "Content-Type": "application/json" } : undefined, body: body ? JSON.stringify(body) : undefined });
    let d; try { d = await r.json(); } catch (e) { throw new Error("Server error, please try again."); }
    if (!r.ok) throw new Error(d.error || "Something went wrong."); return d;
  }
  function seatTierLabel(seats){
    const n = Number(seats || 0);
    if (n > 0 && n <= 4) return "Car · 1–4 Seats";
    if (n >= 5 && n <= 7) return "Toofan / 7-Seater · 5–7 Seats";
    if (n >= 8) return "Traveller / Group · 8+ Seats";
    return "Intercity Rental";
  }
  const fromVehicle = v => {
    const cat = SVC2CAT[v.service] || "cabs";
    const hourly = v.service === "self_drive" || v.service === "bike_rent" || v.service === "driver_hire";
    return { id: "v" + v.id, cat, kind: "vehicle", title: v.name, city: v.city || "", agency: v.agency || "", slug: v.slug,
      rating: v.rating, reviews: Number(v.reviews || 0), verified: true,
      price: Number(v.rate || 0), unit: hourly ? "day" : "km",
      img: v.photo || PH[cat], tags: [v.seats ? `${v.seats} seats · ${seatTierLabel(v.seats)}` : "", "Intercity Rental", Number(v.ac) ? "AC" : "", v.fuel || "", v.gear || ""].filter(Boolean),
      desc: v.terms ? String(v.terms).slice(0, 140) : "", href: "cabs.html?a=" + encodeURIComponent(v.slug || "") + "&v=" + v.id };
  };
  const fromStay = x => {
    const cat = KIND2CAT[x.kind] || "hotels";
    return { id: "s" + x.id, cat, kind: "stay", title: x.name, city: [x.area, x.city].filter(Boolean).join(" · "), agency: "", slug: "",
      rating: x.rating, reviews: Number(x.reviews || 0), verified: Number(x.verified) === 1,
      price: Number(x.from_price || 0), unit: Number(x.beds_t) > 0 && x.kind === "hostel" ? "bed / night" : "night",
      img: x.photo ? "uploads/" + encodeURIComponent(x.photo) : PH[cat],
      tags: [Number(x.instant) ? "Instant confirm" : "", x.max_guests ? "Up to " + x.max_guests + " guests" : "", x.near ? "Near " + x.near : ""].filter(Boolean),
      desc: "", href: "stays.html#s" + x.id };
  };
  const fromTour = t => ({ id: "t" + t.id, cat: "tours", kind: "tour", title: t.title, city: [t.start_city, t.dest].filter(Boolean).join(" → "),
    agency: t.agency || "", slug: t.agency_slug || "", rating: null, reviews: 0, verified: Number(t.verified) === 1,
    price: Number(t.price_pp || 0), unit: "person", img: t.photo || PH.tours,
    tags: [t.days ? t.days + "D / " + (t.nights || 0) + "N" : "", Number(t.addons) ? t.addons + " add-ons" : ""].filter(Boolean),
    desc: t.highlights ? String(t.highlights).slice(0, 140) : "", href: "tours.html#t" + t.id });

  const ROLES = [
    { ic: "🧳", title: "Traveller / Customer", desc: "Book cabs, stays and tours, see your trips, Trip PIN and SOS", href: "cabs.html#trips" },
    { ic: "🏢", title: "Travel Agency Owner", desc: "Fleet, drivers, bookings, khata and your own page", href: "crm/" },
    { ic: "🏨", title: "Hotel & Hostel Host", desc: "Hotels, backpacker hostels, homestays: rooms, dorm beds, check-ins, GST bills", href: "crm/" },
    { ic: "🗺️", title: "Tour Operator & Guide", desc: "Publish day-wise tours with add-ons", href: "crm/" },
    { ic: "🛵", title: "Bike & Self-Drive Rental", desc: "Vehicles, rental handover, deposit and km log", href: "crm/" },
    { ic: "🛂", title: "Visa & Passport Consultant", desc: "Services by country, applications, step tracker", href: "crm/" },
    { ic: "🍽️", title: "Restaurant / Dhaba / Café", desc: "Menu, table bookings and your restaurant page", href: "crm/" },
    { ic: "🤝", title: "Travel Agency (B2B)", desc: "Leads, quotes, tie-ups and commission with other agencies", href: "crm/" },
    { ic: "🚖", title: "Driver", desc: "Duties, Trip PIN, attendance and your verification", href: "crm/" },
    { ic: "👤", title: "Job Seeker (Candidate)", desc: "Job profile, one-tap apply, job alerts in your city", href: "cabs.html?back=index.html%23jobs#trips" },
    { ic: "🧑‍💼", title: "Employer (Hiring)", desc: "Post jobs, see applicants, shortlist and hire", href: "crm/#jobs" },
    { ic: "💼", title: "Corporate / B2B Buyer", desc: "Company trips, monthly bookings, GST bills", href: "cabs.html#trips" },
    { ic: "🛡️", title: "Admin", desc: "Approve partners, safety and analytics", href: "crm/" }
  ];

  /* ===================== 4. STATE (only small preferences are kept in the browser) ===================== */
  const load = (k, def) => { try { const v = localStorage.getItem("y99_" + k); return v ? JSON.parse(v) : def; } catch (e) { return def; } };
  const save = (k, v) => { try { localStorage.setItem("y99_" + k, JSON.stringify(v)); } catch (e) {} };
  const S = {
    view: "home", cat: "all", dockTab: "cabs", searchQ: load("q", ""), sort: "best",
    lang: (q => q && ["en", "hi", "es", "fr", "ar", "zh", "ja", "de", "pt", "ru", "bn", "ur", "id", "mr", "te", "tr", "ta", "vi", "ko", "it"].includes(q) ? q : load("lang", "en"))(new URLSearchParams(location.search).get("lang")), cur: load("cur", "INR"), theme: load("theme", "dark"),
    listings: [], agencies: [], loading: true, err: "", me: null, H: null,
    wishlist: load("wish", []), trCat: "cab", trFrom: "en", trTo: "hi"
  };
  S.fx = { INR: 1 }; S.country = load("country", "");

  /* ===================== 5. HELPERS ===================== */
  const $ = s => document.querySelector(s);
  const esc = s => String(s ?? "").replace(/[&<>"']/g, c => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));
  Object.entries({"en": {"navPlanner": "Trip Planner", "navCart": "Trip cart", "navJobs": "Jobs", "navNet": "Network"}, "hi": {"navPlanner": "ट्रिप प्लानर", "navCart": "ट्रिप कार्ट", "navJobs": "नौकरियाँ", "navNet": "नेटवर्क"}, "es": {"navPlanner": "Planificador", "navCart": "Carrito de viaje", "navJobs": "Empleos", "navNet": "Red"}, "fr": {"navPlanner": "Planificateur", "navCart": "Panier voyage", "navJobs": "Emplois", "navNet": "Réseau"}, "ar": {"navPlanner": "مخطط الرحلة", "navCart": "سلة الرحلة", "navJobs": "وظائف", "navNet": "الشبكة"}, "zh": {"navPlanner": "行程规划", "navCart": "行程车", "navJobs": "工作", "navNet": "人脉"}, "ja": {"navPlanner": "旅行プランナー", "navCart": "旅行カート", "navJobs": "求人", "navNet": "ネットワーク"}, "de": {"navPlanner": "Reiseplaner", "navCart": "Reisekorb", "navJobs": "Jobs", "navNet": "Netzwerk"}, "pt": {"navPlanner": "Planejador", "navCart": "Carrinho de viagem", "navJobs": "Empregos", "navNet": "Rede"}, "ru": {"navPlanner": "Планировщик", "navCart": "Корзина поездки", "navJobs": "Вакансии", "navNet": "Сеть"}}).forEach(([l, o]) => { if (I18N[l]) Object.assign(I18N[l], o); });
  const T = k => (I18N[S.lang] && I18N[S.lang][k]) || I18N.en[k] || k;
  const fmtMoney = inrAmt => { const c = CURR[S.cur] || CURR.INR; const val = inrAmt * c.rate; return c.sym + (S.cur === "INR" ? Math.round(val).toLocaleString("en-IN") : val.toFixed(val < 10 ? 2 : 0)); };
  const fallbackImg = "data:image/svg+xml," + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" width="800" height="500"><rect width="800" height="500" fill="#1A2550"/><text x="50%" y="50%" fill="#F5B731" font-family="sans-serif" font-size="34" font-weight="700" text-anchor="middle" dominant-baseline="middle">99yatra.in</text></svg>');
  // Google Drive share links → a picture address the browser can show (the file must be shared "Anyone with the link")
  const gd = u => { const g = String(u || "").match(/^gd:([\w-]{20,})$/); if (g) return "https://lh3.googleusercontent.com/d/" + g[1] + "=w1200"; const m = String(u || "").match(/drive\.google\.com\/(?:file\/d\/|open\?id=|uc\?(?:export=\w+&)?id=)([\w-]{20,})/); return m ? "https://lh3.googleusercontent.com/d/" + m[1] + "=w1200" : u; };
  const HC = k => S.H && S.H[k];
  const HT = (k, def) => { const v = S.lang === "hi" && HC(k + "_hi") ? HC(k + "_hi") : HC(k); return v ? v : def; };
  /* the page's inline onclick handlers use these */
  window.S = S; window.render = (...a) => render(...a); window.toast = (...a) => toast(...a);
  const SEC = k => !S.H || !S.H.sec || +S.H.sec[k] === 1;
  function toast(msg) { const el = $("#toast"); el.textContent = msg; el.style.display = "block"; clearTimeout(toast._t); toast._t = setTimeout(() => el.style.display = "none", 3200); }
  window.openLightbox = (src, cap) => { $("#lbImg").src = src; $("#lbCap").textContent = cap || ""; $("#lightbox").hidden = false; };
  window.closeLightbox = () => { $("#lightbox").hidden = true; };
  function applyTheme() { document.documentElement.setAttribute("data-theme", S.theme); $("#themeBtn").textContent = S.theme === "dark" ? "☀️" : "🌙"; save("theme", S.theme); }
  function applyLanguage(animate) {
    { const c = document.getElementById("canon"); if (c) c.href = "https://99yatra.in/" + (S.lang === "en" ? "" : "?lang=" + S.lang); }
    const pack = I18N[S.lang] || I18N.en;
    document.documentElement.lang = S.lang; document.documentElement.dir = pack.dir || "ltr"; $("#langSel").value = S.lang;
    document.querySelectorAll("[data-i18n]").forEach(el => { const k = el.getAttribute("data-i18n"); if (pack[k]) el.textContent = pack[k]; });
    if (animate) { document.body.classList.remove("lang-wave"); void document.body.offsetWidth; document.body.classList.add("lang-wave"); }
    save("lang", S.lang);
  }
  function updateHeaderUser() { const b = $("#userBtn"); b.textContent = S.me ? "👤 " + String(S.me.name || "").split(" ")[0] : T("navLogin"); if (typeof bell === "function") bell(); }
  window.nav = function (v) { S.view = v; document.querySelectorAll("#topNav button").forEach(b => b.classList.toggle("on", b.dataset.v === v)); render(); window.scrollTo({ top: 0, behavior: "smooth" }); };
  window.openCat = function (c) {
    S.cat = c; S.searchQ = "";
    S.view = FLEET.includes(c) ? "fleet" : STAYS.includes(c) ? "stays" : c === "tours" ? "tours" : "home";
    document.querySelectorAll("#topNav button").forEach(b => b.classList.toggle("on", b.dataset.v === S.view));
    render(); window.scrollTo({ top: 0, behavior: "smooth" });
  };
  window.toggleWish = function (id, ev) {
    if (ev) ev.stopPropagation();
    const i = S.wishlist.indexOf(id);
    if (i >= 0) { S.wishlist.splice(i, 1); toast("Removed from wishlist"); } else { S.wishlist.push(id); toast("Saved to wishlist ❤️"); }
    save("wish", S.wishlist); render();
  };
  const sorted = list => {
    const l = list.slice();
    if (S.sort === "low") l.sort((a, b) => a.price - b.price);
    else if (S.sort === "high") l.sort((a, b) => b.price - a.price);
    else l.sort((a, b) => (Number(b.rating || 0) * Math.log(2 + b.reviews)) - (Number(a.rating || 0) * Math.log(2 + a.reviews)));
    if (S.boost && S.boost.size) l.sort((a, b) => (S.boost.has(b.id) ? 1 : 0) - (S.boost.has(a.id) ? 1 : 0));
    return l;
  };
  const BUS_TOKENS = new Set(["bus", "buses", "traveller", "traveler", "tempo", "volvo", "coach"]);
  const normText = s => String(s || "").toLowerCase().replace(/\s+/g, " ").trim();
  const matches = item => {
    const q = normText(S.searchQ);
    if (!q) return true;
    const hay = normText([item.title, item.city, item.agency, item.cat, item.kind, item.desc, ...(item.tags || [])].join(" "));
    const isBusItem = item.cat === "buses";
    return q.split(" ").every(tok => {
      if (!tok) return true;
      if (BUS_TOKENS.has(tok) && isBusItem) return true;
      return hay.includes(tok);
    });
  };
  const catMatches = item => {
    if (S.cat === "all") return true;
    if (item.cat === S.cat) return true;
    const q = normText(S.searchQ);
    const hasBusQ = q.split(" ").some(t => BUS_TOKENS.has(t));
    if (hasBusQ && (S.cat === "buses" || S.cat === "cabs") && item.cat === "buses") return true;
    return false;
  };

  /* ===================== 6. CARD ===================== */
  function cardHTML(item) {
    const wished = S.wishlist.includes(item.id);
    const c = CATEGORIES.find(x => x.id === item.cat) || { ic: "✨", name: item.cat };
    const rate = item.rating ? `★ ${esc(item.rating)} <small style="color:var(--mut);font-weight:500">(${item.reviews})</small>` : `<small style="color:var(--mut)">New</small>`;
    return `
      <article class="card">
        <div class="card-img-wrap">
          <img src="${esc(gd(item.img))}" alt="${esc(item.title)}" loading="lazy" onerror="this.src='${fallbackImg}'" onclick="openLightbox(this.src,'${esc(item.title)}')">
          <span class="tag-tl">${c.ic} ${esc(c.name)}</span>${S.boost && S.boost.has(item.id) ? `<span class="tag-tl" style="left:auto;right:52px;background:#f5b400;color:#111">Sponsored</span>` : ""}
          ${S.me && S.me.role === "admin" ? `<span class="pin-code" title="Listing code for pinning">${item.id}</span>` : ""}
          <button class="heart-btn ${wished ? "on" : ""}" onclick="toggleWish('${item.id}',event)" aria-label="Save to wishlist">${wished ? "♥" : "♡"}</button>
        </div>
        <div class="card-body">
          <div class="card-top"><h3>${esc(item.title)}</h3><span class="rating">${rate}</span></div>
          <div style="font-size:12.5px;color:var(--mut)">📍 ${esc(item.city)}${item.slug && S.trust && S.trust[item.slug] && +S.trust[item.slug].warn ? ` <span title="Complaints against this partner were found true" style="color:#fbbf24;font-weight:700">⚠️ Trust ${S.trust[item.slug].score}/100</span>` : ""}${item.agency ? ` · ${item.slug ? `<a href="cabs.html?a=${encodeURIComponent(item.slug)}">${esc(item.agency)}</a>` : esc(item.agency)}` : ""}${item.verified ? ' <span class="vbadge">✓ Verified</span>' : ""}</div>
          ${item.desc ? `<p style="margin:2px 0;font-size:13px;color:var(--mut)">${esc(item.desc)}</p>` : ""}
          <div class="chips">${item.tags.map(t => `<span class="chip">${esc(t)}</span>`).join("")}</div>
          <div class="card-foot">
            <div class="price-b">${item.price ? `<b>${fmtMoney(item.price)}</b> <small>/ ${esc(item.unit)}</small>` : `<small>Ask for price</small>`}</div>
            <span style="display:flex;gap:6px">${item.kind === "rest" ? "" : `<button class="btn sm" title="Add to trip cart" onclick="addToCart('${item.id}',event)">➕ Trip</button>`}<a class="btn pri sm" href="${esc(item.href)}">${item.kind === "rest" ? "Menu & table" : item.kind === "tour" ? T("btnDetails") : T("btnBook")}</a></span>
          </div>
        </div>
      </article>`;
  }
  const emptyBox = msg => `<div class="panel" style="grid-column:1/-1;text-align:center"><p>${msg}</p><button class="btn pri sm" onclick="setDockTab('callback');nav('home')">📞 Free callback request</button></div>`;
  const gridOf = list => S.loading ? `<div class="panel" style="grid-column:1/-1;text-align:center;color:var(--mut)">Loading live listings…</div>`
    : S.err ? emptyBox(esc(S.err)) : list.length ? list.map(cardHTML).join("") : emptyBox(S.searchQ ? `Nothing found for “${esc(S.searchQ)}” yet.` : "Partners are being verified and listed here soon.");
  function homeMedia() {
    let h = "";
    if ((S.reels || []).length) h += `<section class="wrap" style="margin-top:30px"><div class="sec-head"><div><h2>🎬 Reels</h2><p>Short videos from travellers and partners.</p></div><a class="btn sm" href="social.html">See all</a></div>
      <div style="display:flex;gap:14px;overflow-x:auto;padding-bottom:8px">${S.reels.map(r => `<div style="flex:0 0 220px;border-radius:16px;overflow:hidden;background:var(--card2,#111827);border:1px solid var(--line)">
        <div style="position:relative;aspect-ratio:9/16;background:#000">${r.video.type === "file" ? `<video src="${esc(r.video.src)}" controls preload="none" playsinline style="width:100%;height:100%;object-fit:cover"></video>` : `<iframe src="${esc(r.video.src)}" title="Reel" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen style="width:100%;height:100%;border:0"></iframe>`}${+r.featured ? `<span style="position:absolute;top:8px;left:8px;background:#f5b400;color:#111;font-size:11px;font-weight:700;padding:2px 8px;border-radius:999px">⭐ Featured</span>` : ""}</div>
        <a href="social.html#p=${r.id}" style="display:block;padding:8px 10px;color:inherit;text-decoration:none;font-size:13px"><b>${esc(r.name)}</b>${r.place ? ` · 📍 ${esc(r.place)}` : ""}<br><span style="color:var(--mut)">${esc(r.caption)}</span></a></div>`).join("")}</div></section>`;
    if ((S.news || []).length) h += `<section class="wrap" style="margin-top:30px"><div class="sec-head"><div><h2>📰 Travel news</h2><p>Road alerts, festivals, visa rules and offers.</p></div><a class="btn sm" href="news">All news</a></div>
      <div class="grid">${S.news.map(n => `<a class="card" href="news/${encodeURIComponent(n.slug)}" style="text-decoration:none;color:inherit">${n.img ? `<img src="${esc(n.img)}" alt="" loading="lazy" style="width:100%;height:150px;object-fit:cover">` : ""}<div class="card-body"><small style="color:var(--mut)">${esc(n.cat)} · ${esc(String(n.created).slice(0, 10))}</small><h3>${esc(n.title)}</h3>${n.summary ? `<p style="margin:0;color:var(--mut);font-size:13.5px">${esc(n.summary)}</p>` : ""}</div></a>`).join("")}</div></section>`;
    return h;
  }
  const countryBar = () => (S.countries || []).length > 1 ? `<select class="sel-pill" aria-label="Country" onchange="S_country(this.value)"><option value="">🌍 All countries</option>${S.countries.map(c => `<option value="${c}" ${S.country === c ? "selected" : ""}>${FLAG(c)} ${esc(((window.Y99_COUNTRIES || {})[c] || [c])[0])}</option>`).join("")}</select>` : "";
  window.S_country = c => { S.country = c; save("country", c); render(); };
  const sortBar = () => countryBar() + `<select class="sel-pill" aria-label="Sort" onchange="S_sort(this.value)"><option value="best" ${S.sort === "best" ? "selected" : ""}>Best rated</option><option value="low" ${S.sort === "low" ? "selected" : ""}>Price: low to high</option><option value="high" ${S.sort === "high" ? "selected" : ""}>Price: high to low</option></select>`;

  /* ===================== 7. VIEWS ===================== */
  function renderHome() {
    const pins = HC("pins") || [];
    const filtered = sorted(S.listings.filter(i => catMatches(i) && matches(i) && (!S.country || (i.country || "IN") === S.country))).sort((a, b) => (pins.includes(a.id) ? pins.indexOf(a.id) : 999) - (pins.includes(b.id) ? pins.indexOf(b.id) : 999));
    return `
      <section class="hero" id="heroSec">
        <svg class="hero-svg" viewBox="0 0 1200 420" preserveAspectRatio="none" aria-hidden="true">
          <path class="route-main" d="M-40 330 C 240 370, 420 140, 680 230 S 1020 70, 1250 120"></path>
          <path class="route-dash" d="M-40 355 C 240 395, 420 165, 680 255 S 1020 95, 1250 145"></path>
        </svg>
        <div class="bokeh"><span style="left:12%;top:22%"></span><span style="left:38%;top:15%;animation-delay:1.5s"></span><span style="left:65%;top:28%;animation-delay:.7s"></span><span style="left:84%;top:65%;animation-delay:2.2s"></span><span style="left:25%;top:72%;animation-delay:3s"></span></div>
        <div class="wrap hero-grid">
          <div>
            <div class="hero-badge">✦ <span>${esc(HC("badge") || T("heroBadge"))}</span></div>
            <h1>${esc(HT("title", T("heroTitle")))} <span>— Direct &amp; 0% Commission</span></h1>
            <p class="lead">${esc(HT("lead", T("heroLead")))}</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
              <button class="btn pri" onclick="document.getElementById('dq').focus()">🧭 ${esc(T("btnSearch"))}</button>
              <button class="btn" onclick="nav('translator')">🌐 20-Language Translator</button>
              <a class="btn" href="partner.html">🏢 List Fleet / Hotel / Hostel</a>
            </div>
            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:20px;font-size:13.5px;color:#CBD5F5">
              <span>✓ 0% Commission · Pay direct</span><span>✓ 20-Language Live Translator</span><span>✓ 7 Role-Based Portals</span><span>✓ 4-Digit Trip PIN &amp; SOS</span>
            </div>
            <div class="hero-stats">${(HC("stats") || [["13", "Industry Categories"], ["20", "Global Languages"], ["0%", "Middleman Commission"]]).map(x => `<div><b>${esc(x[0])}</b><small>${esc(x[1])}</small></div>`).join("")}</div>
          </div>
          <div class="hero-mosaic">
            ${[PH.hotels, PH.cabs, PH.hostels].map((d, i) => `<img src="${esc(gd((HC("imgs") || [])[i]) || d)}" alt="Travel on 99yatra.in" onerror="this.src='${d}'" onclick="openLightbox(this.src,'99yatra.in')">`).join("")}
          </div>
        </div>
      </section>

      <div class="wrap dock-wrap">
        <div class="dock">
          <div class="dock-tabs">
            ${[["all", "✨ All 12"], ["cabs", "🚖 Cabs & Intercity"], ["hotels", "🏨 Hotels & Resorts"], ["hostels", "🎒 Backpacker Hostels"], ["villas", "🏡 Villas & Homestays"], ["tours", "🧳 Tour Packages"], ["selfdrive", "🚗 Self-Drive & Bikes"], ["callback", "📞 Free Callback Request"]]
              .map(([k, l]) => `<button class="${S.dockTab === k ? "on" : ""}" onclick="setDockTab('${k}')">${l}</button>`).join("")}
          </div>
          ${S.dockTab === "callback" ? `
            <form class="dock-form" onsubmit="submitCallback(event)">
              <div class="field"><label for="cbSvc">Service needed</label><select id="cbSvc"><option value="cab">Cab / Tempo Traveller</option><option value="stay">Hotel / Hostel / Villa</option><option value="tour">Tour package</option><option value="other">Other</option></select></div>
              <div class="field"><label for="cbCity">Route / City</label><input id="cbCity" required placeholder="e.g. Indore to Ujjain"></div>
              <div class="field"><label for="cbName">Your name</label><input id="cbName" required autocomplete="name"></div>
              <div class="field"><label for="cbPhone">WhatsApp / Mobile</label><input id="cbPhone" required inputmode="numeric" maxlength="13" placeholder="10-digit number"></div>
              <input name="website" id="cbWeb" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
              <button class="btn pri" type="submit">📨 Request call</button>
            </form>` : `
            <form class="dock-form" onsubmit="runDockSearch(event)">
              <div class="field"><label for="dq">City / Destination / Vehicle</label><input id="dq" value="${esc(S.searchQ)}" placeholder="City, hostel, cab, villa…"></div>
              <div class="field"><label for="dd">Check-in / Pickup date</label><input id="dd" type="date" value="${esc(load("date", ""))}"></div>
              <div class="field"><label for="dcat">Category</label><select id="dcat">${CATEGORIES.map(c => `<option value="${c.id}" ${(S.dockTab === c.id || (S.dockTab === "selfdrive" && c.id === "selfdrive")) ? "selected" : ""}>${c.ic} ${c.name}</option>`).join("")}</select></div>
              <div class="field"><label for="dt">Travellers</label><input id="dt" type="number" min="1" max="50" value="${esc(load("pax", 2))}"></div>
              <button class="btn pri" type="submit">🔍 ${esc(T("btnSearch"))}</button>
            </form>`}
          <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:8px;margin-top:12px;font-size:13px;color:var(--mut)">
            <span>Are you a Travel Agency, Hotel/Hostel Host, Driver or Corporate buyer? <a href="#" onclick="nav('login');return false;"><b>Choose your login portal →</b></a></span>
            <a href="#" onclick="nav('translator');return false;">🌐 Open live 20-language travel translator</a>
          </div>
        </div>
      </div>

      ${S.searchQ ? `<section class="sec wrap" id="searchResultsSec" style="margin-top:24px;scroll-margin-top:80px">
        <div class="sec-head">
          <div><h2>Search results for "${esc(S.searchQ)}"${S.loading ? "" : ` (${filtered.length})`}</h2><p>Showing matching listings right below search. Prices in <b>${S.cur}</b>.</p></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">${sortBar()}<button class="btn sm" onclick="S_resetFilter()">✕ Reset filter</button></div>
        </div>
        <div class="grid" id="searchResultsGrid">${gridOf(filtered.slice(0, +HC("count") || 24))}</div>
      </section>` : ""}
      ${SEC("cats") || SEC("featured") ? `<div class="wrap" id="y99offers" style="margin:34px auto 0"></div>${homeMedia()}
      <section class="sec wrap" id="catAnchor">
        <div class="sec-head"><div><h2>${esc(T("secCats"))}</h2><p>${esc(T("secCatsSub"))}</p></div>
          ${S.cat !== "all" || S.searchQ ? `<button class="btn sm" onclick="S_resetFilter()">✕ Reset filter</button>` : ""}</div>
        ${SEC("cats") ? `<div class="cat-grid">${CATEGORIES.map(c => `<button type="button" class="cat-pill ${S.cat === c.id ? "on" : ""}" onclick="pickHomeCat('${c.id}')"><span class="ic">${c.ic}</span><b>${esc(c.name)}</b><small>${esc(c.sub)}</small></button>`).join("")}</div>` : ""}
        ${SEC("featured") ? `<div class="sec-head" style="margin-top:26px">
          <div><h2>${esc(T("secFeatured"))}${S.loading ? "" : ` (${filtered.length})`}</h2><p>Live listings from verified partners. Prices in <b>${S.cur}</b>.</p></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap"><input class="sel-pill" style="min-width:200px" placeholder="Filter by city, name or type…" value="${esc(S.searchQ)}" oninput="S_q(this.value)" aria-label="Filter">${sortBar()}</div>
        </div>
        <div class="grid" id="homeGrid">${gridOf(filtered.slice(0, +HC("count") || 24))}</div>` : ""}
      </section>` : ""}

      ${S.agencies.length && SEC("agencies") ? `<section class="sec wrap">
        <div class="sec-head"><div><h2>${esc(T("secAgencies"))}</h2><p>Open any partner's own 99yatra.in page to see their full fleet and contact them directly.</p></div><a class="btn sm" href="partner.html">Become a partner →</a></div>
        <div class="grid">${S.agencies.slice(0, 8).map(a => `
          <div class="panel" style="margin:0;display:flex;flex-direction:column;gap:8px">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px"><b style="font-size:17px">${esc(a.brand)}</b><span class="vbadge">✓ Verified</span></div>
            <div style="font-size:13px;color:var(--mut)">📍 ${esc(a.city || "")}${a.rating ? ` · ★ ${esc(a.rating)} (${a.reviews})` : ""} · ${a.vehicles} vehicles</div>
            ${a.tagline ? `<p style="margin:0;font-size:13.5px;color:var(--mut)">${esc(a.tagline)}</p>` : ""}
            <div style="margin-top:auto;padding-top:10px;display:flex;gap:8px"><a class="btn pri sm" style="flex:1" href="cabs.html?a=${encodeURIComponent(a.slug)}">Open storefront</a>${a.catalogue ? `<a class="btn sm" href="${esc(/^gd:/.test(a.catalogue) ? "https://drive.google.com/file/d/" + a.catalogue.slice(3) + "/view" : a.catalogue)}" target="_blank" rel="noopener">📘 Catalogue</a>` : ""}</div>
          </div>`).join("")}</div>
      </section>` : ""}

      ${SEC("social") ? `<section class="sec wrap">
        <div class="sec-head"><div><h2>Travel feed, reels &amp; chat</h2><p>Trip photos, short videos, honest tips — and direct chat with verified partners.</p></div></div>
        <div class="tiles">
          <a class="tile" href="social.html"><span class="ti">📰</span><b>Travel feed</b><small>Stories, tips and questions from travellers</small></a>
          <a class="tile" href="social.html"><span class="ti">🎬</span><b>Reels &amp; videos</b><small>Short travel videos from places and partners</small></a>
          <a class="tile" href="social.html#dm"><span class="ti">💬</span><b>Chat</b><small>Message agencies and hosts directly</small></a>
          <a class="tile" href="app.html"><span class="ti">📲</span><b>Get the apps</b><small>Customer app and Partner app for Android</small></a>
          <a class="tile" href="#" onclick="nav('visa');return false;"><span class="ti">🛂</span><b>Visa & passport</b><small>Compare consultants by country, fees and time</small></a>
          <a class="tile" href="#" onclick="nav('groups');return false;"><span class="ti">🧭</span><b>Trip groups</b><small>Find people for the same trip, share cab & stay</small></a>
          <a class="tile" href="#" onclick="nav('jobs');return false;"><span class="ti">💼</span><b>Travel jobs</b><small>Driver, guide, hotel staff and more — apply in one tap</small></a>
          <a class="tile" href="#" onclick="nav('network');return false;"><span class="ti">🤝</span><b>Travel network</b><small>Connect with agencies, hotels, drivers and guides</small></a>
          <a class="tile" href="guidelines.html"><span class="ti">🛡️</span><b>Trust &amp; safety</b><small>Verified partners, Trip PIN, live trip share, SOS</small></a>
        </div>
      </section>` : ""}
      ${SEC("apps") ? `<section class="sec wrap">
        <div class="panel" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px;border-color:rgba(245,183,49,.45)">
          <div><h2 style="margin:0 0 4px">📊 CRM &amp; accounting for partners</h2><p style="margin:0;color:var(--mut)">Bookings, drivers, khata, invoices, expenses and your own booking page — free during launch.</p></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn pri" href="crm/">Open partner CRM</a><a class="btn" href="partner.html">Register free</a></div>
        </div>
      </section>` : ""}
      ${SEC("events") ? `<section class="sec wrap">
        <div class="panel" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:14px">
          <div><h2 style="margin:0 0 4px">${esc(T("secEvents"))}</h2><p style="margin:0;color:var(--mut)">Festivals, fairs and travel expos — plan your cab and stay early.</p></div>
          <a class="btn pri" href="events.html">See events →</a>
        </div>
      </section>` : ""}`;
  }

  function renderCategoryPage(mode) {
    const sets = {
      fleet: { title: "Cabs, Self-Drive, Bikes, Buses & Drivers", sub: "Verified drivers, transparent fares, book straight with the agency.", cats: FLEET },
      stays: { title: "Hotels, Backpacker Hostels, Villas & Pilgrim Stays", sub: "Rooms, dorm beds, whole villas, camps and dharamshalas — booked directly.", cats: STAYS },
      tours: { title: "Tour Packages", sub: "Day-wise plans, clear inclusions and add-ons from verified operators.", cats: ["tours"] }
    };
    const cfg = sets[mode];
    const items = sorted(S.listings.filter(x => cfg.cats.includes(x.cat) && (!cfg.cats.includes(S.cat) || x.cat === S.cat) && matches(x)));
    const more = mode === "stays" ? `<a class="btn sm" href="stays.html">Open full stays search →</a>` : mode === "tours" ? `<a class="btn sm" href="tours.html">All tours →</a>` : `<a class="btn sm" href="cabs.html">Open cab booking →</a>`;
    return `
      <section class="sec wrap">
        <div class="sec-head"><div><h2>${cfg.title}</h2><p>${cfg.sub}</p></div><div style="display:flex;gap:8px;flex-wrap:wrap">${sortBar()} ${more}</div></div>
        ${cfg.cats.length > 1 ? `<div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px">
          <button class="btn sm ${!cfg.cats.includes(S.cat) ? "pri" : ""}" onclick="S.cat='all';render()">All</button>
          ${cfg.cats.map(cid => { const c = CATEGORIES.find(x => x.id === cid); return `<button class="btn sm ${S.cat === cid ? "pri" : ""}" onclick="pickCat('${cid}')">${c.ic} ${c.name}</button>`; }).join("")}</div>` : ""}
        <div class="grid">${gridOf(items)}</div>
      </section>`;
  }

  function renderLoginPortal() {
    return `
      <section class="sec wrap">
        ${S.me ? `<div class="panel" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;border-color:rgba(245,183,49,.5)">
          <div><span class="st-pill st-ok">Logged in</span><h2 style="margin:6px 0 2px">Welcome, ${esc(S.me.name || "")}</h2></div>
          <div style="display:flex;gap:8px;flex-wrap:wrap">${S.me.role === "customer" ? `<a class="btn pri" href="cabs.html#trips">My trips →</a>` : `<a class="btn pri" href="crm/">Open my portal →</a>`}<button class="btn danger" onclick="logoutUser()">Log out</button></div>
        </div>` : ""}
        <div class="panel">
          <h2 style="margin:0 0 6px">Login — choose your account type</h2>
          <p style="margin:0;color:var(--mut);font-size:13.5px">One account works across 99yatra.in. New partners are checked by our team before going live.</p>
          <div class="role-grid">${ROLES.map(r => `<a class="role-card" href="${r.href}" style="color:inherit"><span class="ric">${r.ic}</span><b>${esc(r.title)}</b><small>${esc(r.desc)}</small></a>`).join("")}</div>
          <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px"><a class="btn pri" href="partner.html">Register agency / fleet</a><a class="btn" href="host.html">Register hotel / hostel / homestay</a><a class="btn" href="bookings.html">My bookings</a></div>
        </div>
      </section>`;
  }
  /* ===================== 8. LIVE 10-LANGUAGE TRANSLATOR VIEW ===================== */
  function renderTranslator() {
    const langOpts = Object.entries(I18N).map(([k, v]) => `<option value="${k}">${v.name} (${k.toUpperCase()})</option>`).join("");
    const phrases = PHRASEBOOK[S.trCat] || PHRASEBOOK.cab;
    return `
      <section class="sec wrap">
        <div class="sec-head">
          <div>
            <h2>🌐 99yatra.in Live Travel Translator (20 World Languages)</h2>
            <p>Communicate effortlessly with drivers, hotel receptionists, hostel hosts &amp; local guides — with live Voice Speak &amp; Audio Listen.</p>
          </div>
        </div>
        <div class="tr-box">
          <div class="tr-grid">
            <div class="tr-pane">
              <select id="trFrom" class="sel-pill" style="width:100%" onchange="S.trFrom=this.value">${langOpts}</select>
              <textarea id="trIn" placeholder="Type or click 🎤 Speak... (e.g. Please take me to the hotel)"></textarea>
              <div class="tr-actions">
                <button class="btn sm" onclick="startVoiceInput()">🎤 Speak</button>
                <button class="btn sm" onclick="speakText('trIn', S.trFrom)">🔊 Listen</button>
                <button class="btn sm" onclick="document.getElementById('trIn').value='';document.getElementById('trOut').value=''">Clear</button>
              </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;align-items:center">
              <button class="btn sm" onclick="swapTrLang()" title="Swap Languages">⇄ Swap</button>
              <button class="btn pri" onclick="runLiveTranslate()">Translate →</button>
            </div>
            <div class="tr-pane">
              <select id="trTo" class="sel-pill" style="width:100%" onchange="S.trTo=this.value">${langOpts}</select>
              <textarea id="trOut" readonly placeholder="Translation appears here..."></textarea>
              <div class="tr-actions">
                <button class="btn sm pri" onclick="speakText('trOut', S.trTo)">🔊 Listen Translation</button>
                <button class="btn sm" onclick="copyTr()">📋 Copy</button>
              </div>
            </div>
          </div>

          <div style="margin-top:24px;border-top:1px solid var(--line);padding-top:18px">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
              <h3 style="margin:0;font-family:'Plus Jakarta Sans',sans-serif">⚡ Instant Travel Phrasebook (Works 100% Offline)</h3>
              <div style="display:flex;gap:6px;flex-wrap:wrap">
                ${[["cab", "🚖 Cab & Route"], ["hotel", "🏨 Hotel & Hostel"], ["food", "🍽️ Food & Pay"], ["emergency", "🆘 Emergency"]].map(([k, l]) =>
                  `<button class="btn sm ${S.trCat === k ? "pri" : ""}" onclick="S.trCat='${k}';render()">${l}</button>`
                ).join("")}
              </div>
            </div>
            <div class="phrase-grid">
              ${phrases.map((p, idx) => `
                <div class="phrase-card" onclick="usePhrase('${S.trCat}', ${idx})">
                  <b>${esc(p[S.trFrom] || p.en)}</b>
                  <small style="color:var(--gold);display:block;margin-top:4px">${esc(p[S.trTo] || p.hi)}</small>
                </div>
              `).join("")}
            </div>
          </div>
        </div>
      </section>
    `;
  }

  /* ===================== JOBS & NETWORK (v9.2) ===================== */
  const LOGIN_URL = "cabs.html#trips";
  const loginTo = (back, reg) => "cabs.html?back=" + encodeURIComponent(back) + (reg ? "&mode=register" : "") + "#trips";
  const needLogin = what => `<div class="panel" style="text-align:center"><p style="margin:0 0 10px">Please log in to ${what}.</p><a class="btn pri" href="${loginTo("index.html#" + (S.view === "home" ? "account" : S.view))}">Log in</a> <a class="btn" href="${loginTo("index.html#" + (S.view === "home" ? "account" : S.view), 1)}">Join free</a></div>`;
  const sal = j => !j.sal_min && !j.sal_max ? "Salary: talk to employer" : fmtMoney(j.sal_min || j.sal_max) + (j.sal_max && j.sal_min ? " – " + fmtMoney(j.sal_max) : "") + " / " + j.sal_per;
  S.jf = { q: "", city: "", role: "" }; S.jobs = null; S.jroles = {}; S.pf = { q: "", city: "", kind: "" }; S.people = null; S.conns = null; S.myp = null;
  async function loadJobs() { try { const d = await api("jobs_list", S.jf); S.jobs = d.jobs; S.jroles = d.roles; } catch (e) { S.jobs = []; toast(e.message); } render(); }
  function renderJobs() {
    if (S.jobs === null) { loadJobs(); return `<section class="sec wrap"><div class="panel" style="text-align:center;color:var(--mut)">Loading jobs…</div></section>`; }
    const opts = Object.entries(S.jroles).map(([k, l]) => `<option value="${k}" ${S.jf.role === k ? "selected" : ""}>${esc(l)}</option>`).join("");
    return `<section class="sec wrap">
      <div class="sec-head"><div><h2>💼 Travel jobs</h2><p>Drivers, guides, hotel &amp; homestay staff, tour managers and more — posted by verified travel businesses.</p></div>
        <div></div></div>
      ${jobRoles()}
      <form class="dock" style="margin-bottom:18px" onsubmit="jobSearch(event)"><div class="dock-form" style="grid-template-columns:1.4fr 1fr 1fr auto">
        <div class="field"><label for="jq">Search</label><input id="jq" value="${esc(S.jf.q)}" placeholder="Job title or company"></div>
        <div class="field"><label for="jc">City</label><input id="jc" value="${esc(S.jf.city)}" placeholder="Any city"></div>
        <div class="field"><label for="jr">Kind of job</label><select id="jr"><option value="">All jobs</option>${opts}</select></div>
        <button class="btn pri" type="submit">🔍 Find jobs</button></div></form>
      <div class="grid">${S.jobs.length ? S.jobs.map(j => `
        <article class="card"><div class="card-body">
          <div class="card-top"><h3>${esc(j.title)}</h3><span class="st-pill st-wait">${esc(j.jtype)}</span></div>
          <div style="font-size:13px;color:var(--mut)">🏢 ${j.org_slug ? `<a href="cabs.html?a=${encodeURIComponent(j.org_slug)}">${esc(j.org)}</a>` : esc(j.org)}${j.verified ? ' <span class="vbadge">✓ Verified</span>' : ""} · 📍 ${esc(j.city)}</div>
          <div class="chips"><span class="chip">${esc(j.role_label)}</span>${j.exp_min ? `<span class="chip">${j.exp_min}+ yrs</span>` : `<span class="chip">Freshers OK</span>`}${j.openings > 1 ? `<span class="chip">${j.openings} openings</span>` : ""}</div>
          <div class="card-foot"><div class="price-b"><b style="font-size:15px">${esc(sal(j))}</b></div><button class="btn pri sm" onclick="openJob(${j.id})">View &amp; apply</button></div>
        </div></article>`).join("") : `<div class="panel" style="grid-column:1/-1;text-align:center">No open jobs match yet. Check again soon.</div>`}</div>
    </section>`;
  }
  function jobRoles() {
    const emp = S.me && ["owner", "manager", "admin"].includes(S.me.role);
    return `<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px;margin-bottom:18px">
      <div class="panel" style="margin:0"><h3 style="margin:0 0 4px">👤 Candidate — looking for a job</h3><p style="margin:0 0 10px;color:var(--mut);font-size:13.5px">Make your profile once, apply in one tap, get alerts for new jobs in your city.</p>
        ${S.me && !emp ? `<div style="display:flex;gap:8px;flex-wrap:wrap"><button class="btn pri sm" onclick="editMyProfile()">My job profile</button><button class="btn sm" onclick="showMyApps()">My applications</button><button class="btn sm" onclick="S.acct='notes';nav('account')">🔔 Job alerts</button></div>`
          : S.me ? `<small style="color:var(--mut)">You are logged in as a business. Log out and use your personal number to apply.</small>`
          : `<div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn pri sm" href="${loginTo("index.html#jobs")}">Candidate login</a><a class="btn sm" href="${loginTo("index.html#jobs", 1)}">New candidate — join free</a></div>`}</div>
      <div class="panel" style="margin:0"><h3 style="margin:0 0 4px">🏢 Employer — hiring staff</h3><p style="margin:0 0 10px;color:var(--mut);font-size:13.5px">Agencies, hotels, hostels, restaurants and tour operators post jobs, see applicants and hire.</p>
        ${emp ? `<a class="btn pri sm" href="crm/#jobs">Post a job / see applicants</a>` : `<div style="display:flex;gap:8px;flex-wrap:wrap"><a class="btn pri sm" href="crm/#jobs">Employer login</a><a class="btn sm" href="partner.html">Register your business — free</a></div>`}</div></div>`;
  }
  window.jobSearch = e => { e.preventDefault(); S.jf = { q: $("#jq").value.trim(), city: $("#jc").value.trim(), role: $("#jr").value }; S.jobs = null; render(); };
  const modal = $("#modal");
  const showModal = (title, body, foot) => { modal.innerHTML = `<div class="m-head"><h3>${title}</h3><button class="xbtn" aria-label="Close" onclick="document.getElementById('modal').close()">×</button></div><div class="m-body">${body}</div>${foot ? `<div class="m-foot">${foot}</div>` : ""}`; if (!modal.open) modal.showModal(); };
  window.openJob = async id => {
    try {
      const j = await api("job_get", { id });
      showModal(esc(j.title), `<div style="color:var(--mut);font-size:13.5px;margin-bottom:10px">🏢 ${esc(j.org)}${j.verified ? ' <span class="vbadge">✓ Verified</span>' : ""} · 📍 ${esc(j.city)} · ${esc(j.jtype)} · ${esc(j.role_label)}</div>
        <p style="margin:0 0 10px"><b>${esc(sal(j))}</b>${j.exp_min ? ` · ${j.exp_min}+ years experience` : " · Freshers can apply"}</p>
        <div style="white-space:pre-line;font-size:14px">${esc(j.descr || "")}</div>
        ${S.me ? (j.applied ? `<div class="panel" style="margin-top:14px">You applied — status: <b>${esc(j.applied)}</b></div>` : `<div class="field" style="margin-top:14px"><label for="japn">Short note to the employer (optional)</label><textarea id="japn" maxlength="500" rows="3" placeholder="Your experience, licence, languages…"></textarea></div><p style="font-size:12.5px;color:var(--mut)">The employer sees your name, phone and network profile.</p>`) : needLogin("apply")}`,
        S.me && !j.applied ? `<button class="btn" onclick="nav('network')">Edit my profile</button><button class="btn pri" onclick="applyJob(${j.id})">Apply now</button>` : "");
    } catch (e) { toast(e.message); }
  };
  window.applyJob = async id => { try { await api("job_apply", null, { job_id: id, note: ($("#japn") || {}).value || "" }); modal.close(); toast("✅ Applied! The employer will contact you."); } catch (e) { toast(e.message); } };
  window.showMyApps = async () => { try { const l = await api("my_apps"); showModal("My applications", l.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Job</th><th>Company</th><th>Status</th></tr></thead><tbody>${l.map(a => `<tr><td><b>${esc(a.title)}</b><br><small style="color:var(--mut)">${esc(a.city)} · ${esc(String(a.created).slice(0, 10))}</small></td><td>${esc(a.org)}</td><td><span class="st-pill ${a.status === "hired" || a.status === "shortlisted" ? "st-ok" : a.status === "rejected" ? "st-bad" : "st-wait"}">${esc(a.status)}</span></td></tr>`).join("")}</tbody></table></div>` : "<p>You have not applied to any job yet.</p>"); } catch (e) { toast(e.message); } };

  async function loadPeople() { try { S.people = await api("people_list", S.pf); } catch (e) { S.people = []; toast(e.message); } render(); }
  const ROLE_TXT = { owner: "Business", manager: "Business", driver: "Driver", customer: "Traveller" };
  function renderNetwork() {
    if (S.people === null) { loadPeople(); return `<section class="sec wrap"><div class="panel" style="text-align:center;color:var(--mut)">Loading the network…</div></section>`; }
    const kinds = [["", "Everyone"], ["business", "Agencies & hotels"], ["driver", "Drivers"], ["work", "Open to work"], ["traveller", "Travellers"]];
    const btn = p => p.me ? `<span class="chip">You</span>` : !S.me ? `<a class="btn sm" href="${LOGIN_URL}">Connect</a>`
      : p.conn === "accepted" ? `<span class="vbadge">✓ Connected</span>` : p.conn === "sent" ? `<span class="chip">Request sent</span>` : p.conn === "received" ? `<button class="btn pri sm" onclick="showConns()">Respond</button>`
      : `<button class="btn pri sm" onclick="connectTo(${p.id},'connect')">Connect</button>${p.org && S.me && ["owner", "manager"].includes(S.me.role) ? ` <button class="btn sm" onclick="connectTo(${p.id},'tieup')">🤝 Tie-up</button>` : ""}`;
    return `<section class="sec wrap">
      <div class="sec-head"><div><h2>🤝 Travel network</h2><p>Find and connect with travel agencies, hotels, homestays, drivers, guides and travellers. Phone numbers are shared only after both agree.</p></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">${S.me ? `<button class="btn sm" onclick="showConns()">My connections &amp; requests</button><button class="btn pri sm" onclick="editMyProfile()">My network profile</button>` : `<a class="btn pri sm" href="${LOGIN_URL}">Log in to join</a>`}</div></div>
      <form class="dock" style="margin-bottom:12px" onsubmit="peopleSearch(event)"><div class="dock-form" style="grid-template-columns:1.4fr 1fr auto">
        <div class="field"><label for="pq">Search</label><input id="pq" value="${esc(S.pf.q)}" placeholder="Name, business, skill…"></div>
        <div class="field"><label for="pc">City</label><input id="pc" value="${esc(S.pf.city)}" placeholder="Any city"></div>
        <button class="btn pri" type="submit">🔍 Search</button></div></form>
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:16px">${kinds.map(([k, l]) => `<button class="btn sm ${S.pf.kind === k ? "pri" : ""}" onclick="peopleKind('${k}')">${l}</button>`).join("")}</div>
      <div class="grid">${S.people.length ? S.people.map(p => `
        <article class="card"><div class="card-body">
          <div class="card-top"><h3>${esc(p.org || p.name)}</h3>${p.verified ? '<span class="vbadge">✓ Verified</span>' : ""}</div>
          <div style="font-size:13px;color:var(--mut)">${esc(ROLE_TXT[p.role] || "")}${p.org ? " · " + esc(p.name) : ""}${p.city ? " · 📍 " + esc(p.city) : ""}</div>
          ${p.headline ? `<p style="margin:2px 0;font-size:13.5px">${esc(p.headline)}</p>` : ""}
          <div class="chips">${p.open_work ? `<span class="chip" style="color:var(--ok)">● Open to work</span>` : ""}${p.exp_years ? `<span class="chip">${p.exp_years} yrs exp.</span>` : ""}${(p.skills || "").split(",").filter(x => x.trim()).slice(0, 4).map(s => `<span class="chip">${esc(s.trim())}</span>`).join("")}${p.langs ? `<span class="chip">🗣 ${esc(p.langs)}</span>` : ""}</div>
          <div class="card-foot">${p.slug ? `<a class="btn sm" href="cabs.html?a=${encodeURIComponent(p.slug)}">Page</a>` : "<span></span>"}<div>${btn(p)}</div></div>
        </div></article>`).join("") : `<div class="panel" style="grid-column:1/-1;text-align:center">Nobody here yet for this search. ${S.me ? `<button class="btn pri sm" onclick="editMyProfile()">Add your profile</button>` : ""}</div>`}</div>
    </section>`;
  }
  window.peopleSearch = e => { e.preventDefault(); S.pf.q = $("#pq").value.trim(); S.pf.city = $("#pc").value.trim(); S.people = null; render(); };
  window.peopleKind = k => { S.pf.kind = k; S.people = null; render(); };
  window.connectTo = (id, kind) => {
    showModal(kind === "tieup" ? "🤝 Business tie-up request" : "Connect", `<div class="field"><label for="cnote">${kind === "tieup" ? "What do you propose? (commission, package deal, referrals…)" : "Short note (optional)"}</label><textarea id="cnote" maxlength="500" rows="3"></textarea></div><p style="font-size:12.5px;color:var(--mut)">Your phone number is shared only if they accept.</p>`,
      `<button class="btn" onclick="document.getElementById('modal').close()">Cancel</button><button class="btn pri" onclick="sendConn(${id},'${kind}')">Send request</button>`);
  };
  window.sendConn = async (id, kind) => { try { const r = await api("conn_send", null, { to_id: id, kind, note: $("#cnote").value }); modal.close(); toast(r.accepted ? "✅ Connected!" : "Request sent."); S.people = null; render(); } catch (e) { toast(e.message); } };
  window.showConns = async () => {
    try {
      const l = await api("conn_list"), inc = l.filter(c => c.dir === "in" && c.status === "pending"), acc = l.filter(c => c.status === "accepted"), out = l.filter(c => c.dir === "out" && c.status === "pending");
      const nm = c => `<b>${esc(c.org || c.name)}</b>${c.org ? ` <small style="color:var(--mut)">${esc(c.name)}</small>` : ""}${c.kind === "tieup" ? ' <span class="st-pill st-wait">🤝 tie-up</span>' : ""}`;
      showModal("My network", `
        <h4 style="margin:0 0 6px">Requests for you (${inc.length})</h4>${inc.map(c => `<div class="panel" style="margin:6px 0;padding:12px">${nm(c)}${c.note ? `<div style="font-size:13px;color:var(--mut);margin-top:4px">${esc(c.note)}</div>` : ""}<div style="margin-top:8px;display:flex;gap:6px"><button class="btn pri sm" onclick="setConn(${c.id},1)">Accept</button><button class="btn sm" onclick="setConn(${c.id},0)">Decline</button></div></div>`).join("") || "<p style='color:var(--mut)'>None.</p>"}
        <h4 style="margin:14px 0 6px">Connected (${acc.length})</h4>${acc.map(c => `<div class="panel" style="margin:6px 0;padding:12px;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap;align-items:center"><div>${nm(c)}<div style="font-size:13px">📞 <a href="tel:${esc(c.phone)}">${esc(c.phone)}</a></div></div><a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/91${String(c.phone || "").replace(/\\D/g, "").slice(-10)}">WhatsApp</a></div>`).join("") || "<p style='color:var(--mut)'>None yet.</p>"}
        <h4 style="margin:14px 0 6px">Sent, waiting (${out.length})</h4>${out.map(c => `<div style="font-size:13.5px;margin:4px 0">${nm(c)} <button class="btn sm" onclick="delConn(${c.id})">Cancel</button></div>`).join("") || "<p style='color:var(--mut)'>None.</p>"}`);
    } catch (e) { toast(e.message); }
  };
  window.setConn = async (id, acc) => { try { await api("conn_set", null, { id, accept: acc }); toast(acc ? "Connected!" : "Declined."); S.people = null; showConns(); } catch (e) { toast(e.message); } };
  window.delConn = async id => { try { await api("conn_del", null, { id }); showConns(); } catch (e) { toast(e.message); } };
  window.editMyProfile = async () => {
    try {
      const d = await api("people_me"), p = d.profile, f = (id, l, v, ph, max) => `<div class="field"><label for="${id}">${l}</label><input id="${id}" value="${esc(v || "")}" maxlength="${max}" placeholder="${ph}"></div>`;
      showModal("My network profile", `<div style="display:grid;gap:10px">
        ${f("mp_h", "One-line headline", p.headline, "e.g. Outstation driver, 8 years, Innova & Tempo", 120)}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">${f("mp_c", "City", p.city, "Indore", 80)}${f("mp_e", "Years of experience", p.exp_years || "", "0", 2)}</div>
        ${f("mp_s", "Skills (comma separated)", p.skills, "Highway driving, English, First aid", 300)}${f("mp_l", "Languages", p.langs, "Hindi, English, Marathi", 120)}
        <div class="field"><label for="mp_a">About</label><textarea id="mp_a" maxlength="1000" rows="3">${esc(p.about || "")}</textarea></div>
        <div class="field"><label for="mp_g">I am (optional — needed for women-only trip groups)</label><select id="mp_g"><option value="">Prefer not to say</option><option value="female" ${p.gender === "female" ? "selected" : ""}>Woman</option><option value="male" ${p.gender === "male" ? "selected" : ""}>Man</option><option value="other" ${p.gender === "other" ? "selected" : ""}>Other</option></select></div>
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="mp_o" ${+p.open_work ? "checked" : ""}> I am open to work (shows a badge to employers)</label>
        <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" id="mp_v" ${+p.listed ? "checked" : ""}> Show me in the network directory</label></div>`,
        `<button class="btn pri" onclick="saveMyProfile()">Save profile</button>`);
    } catch (e) { toast(e.message); }
  };
  window.saveMyProfile = async () => { try { await api("people_save", null, { headline: $("#mp_h").value, city: $("#mp_c").value, exp_years: +$("#mp_e").value || 0, skills: $("#mp_s").value, langs: $("#mp_l").value, about: $("#mp_a").value, open_work: $("#mp_o").checked ? 1 : 0, listed: $("#mp_v").checked ? 1 : 0, gender: $("#mp_g").value }); modal.close(); toast("Profile saved."); S.people = null; render(); } catch (e) { toast(e.message); } };

  /* ===================== v9.3: CART · PLANNER · MY ACCOUNT · ALERTS ===================== */
  const KMAP = { v: "vehicle", s: "stay", t: "tour" };
  S.cart = load("cart", []); S.acct = "bk"; S.notes = 0;
  const saveCart = () => { save("cart", S.cart); const c = $("#cartN"); if (c) c.textContent = S.cart.length ? " " + S.cart.length : ""; };
  window.addToCart = (id, ev) => { if (ev) ev.stopPropagation(); if (S.cart.includes(id)) { toast("Already in your trip cart."); return; } if (S.cart.length >= 12) { toast("Up to 12 items in one trip."); return; } S.cart.push(id); saveCart(); toast("Added to trip 🧳"); };
  window.rmCart = id => { S.cart = S.cart.filter(x => x !== id); saveCart(); render(); };
  const byId = id => S.listings.find(i => i.id === id);
  /* server copy of the wishlist, for price-drop alerts */
  const _tw = window.toggleWish;
  window.toggleWish = function (id, ev) { _tw(id, ev); if (S.me) api("wish_toggle", null, { kind: KMAP[id[0]], id: +id.slice(1) }).catch(() => {}); };

  function renderCart() {
    const items = S.cart.map(byId).filter(Boolean);
    const dflt = new Date(Date.now() + 864e5).toISOString().slice(0, 10);
    return `<section class="sec wrap"><div class="sec-head"><div><h2>${T("navCart")}</h2><p>Put cab, stay and tour in one trip. Send it once — each partner gets your request and calls you with the final price.</p></div><button class="btn sm" onclick="nav('planner')">🗺️ ${T("navPlanner")}</button></div>
      ${items.length ? `<div class="grid">${items.map(i => `<article class="card"><div class="card-body"><div class="card-top"><h3>${esc(i.title)}</h3><button class="btn sm" onclick="rmCart('${i.id}')">Remove</button></div><div style="font-size:13px;color:var(--mut)">📍 ${esc(i.city)}${i.agency ? " · " + esc(i.agency) : ""}</div><div class="price-b">${i.price ? `<b>${fmtMoney(i.price)}</b> <small>/ ${esc(i.unit)}</small>` : "<small>Ask for price</small>"}</div></div></article>`).join("")}</div>
      <form class="dock" style="margin-top:18px" onsubmit="sendCart(event)"><div class="dock-form" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
        <div class="field"><label for="ct_d">Start date</label><input id="ct_d" type="date" min="${dflt}" value="${dflt}" required></div>
        <div class="field"><label for="ct_n">Days</label><input id="ct_n" type="number" min="1" max="30" value="${S.plan ? S.plan.days : 2}"></div>
        <div class="field"><label for="ct_p">People</label><input id="ct_p" type="number" min="1" max="60" value="${S.plan ? S.plan.pax : 2}"></div>
        <div class="field"><label for="ct_ph">Phone</label><input id="ct_ph" inputmode="numeric" maxlength="14" value="${esc(S.me && S.me.phone || "")}"></div>
        <div class="field" style="grid-column:1/-1"><label for="ct_note">Note (pickup, food, room type…)</label><input id="ct_note" maxlength="300"></div>
        <button class="btn pri" type="submit">${S.me ? "📨 Send trip request" : "Log in to send"}</button></div></form>
      <p style="font-size:12.5px;color:var(--mut)">Cab fares depend on kilometres, so the agency quotes them. Stay and tour amounts are estimates until the partner confirms.</p>`
      : `<div class="panel" style="text-align:center">Your trip cart is empty. Tap <b>➕ Trip</b> on any cab, stay or tour — or let the planner fill it.<br><br><button class="btn pri sm" onclick="nav('planner')">🗺️ ${T("navPlanner")}</button></div>`}</section>`;
  }
  window.sendCart = async e => {
    e.preventDefault(); if (!S.me) { location.href = LOGIN_URL; return; }
    const items = S.cart.map(id => ({ kind: KMAP[id[0]], id: +id.slice(1) }));
    try { const r = await api("combo_save", null, { items, start_date: $("#ct_d").value, days: +$("#ct_n").value, pax: +$("#ct_p").value, phone: $("#ct_ph").value, note: $("#ct_note").value });
      S.cart = []; saveCart(); toast(`✅ Trip #${r.id} sent to ${r.partners} partner(s).`); S.acct = "trips"; nav("account"); } catch (err) { toast(err.message); }
  };

  /* planner: builds a plan only from real listings in that city */
  function renderPlanner() {
    const p = S.plan || { city: "", days: 2, pax: 2, style: "budget" };
    const cities = [...new Set(S.listings.map(i => String(i.city).split(/ · | → /).pop().trim()).filter(Boolean))].sort();
    let out = "";
    if (S.plan) {
      const inCity = i => String(i.city).toLowerCase().includes(p.city.toLowerCase());
      const best = (l, k) => l.sort((a, b) => p.style === "comfort" ? (+b.rating || 0) - (+a.rating || 0) || b.price - a.price : (a.price || 9e9) - (b.price || 9e9))[0];
      const stay = p.days > 1 ? best(S.listings.filter(i => i.kind === "stay" && inCity(i))) : null;
      const cab = best(S.listings.filter(i => i.kind === "vehicle" && inCity(i) && (parseInt(i.tags[0]) || 4) >= Math.min(p.pax, 50)));
      const tours = S.listings.filter(i => i.kind === "tour" && inCity(i)).sort((a, b) => a.price - b.price).slice(0, Math.max(0, p.days - 1));
      const rooms = Math.ceil(p.pax / 2), nights = Math.max(0, p.days - 1);
      const stayAmt = stay ? stay.price * nights * rooms : 0, tourAmt = tours.reduce((s, t) => s + t.price * p.pax, 0);
      const dayRows = Array.from({ length: p.days }, (_, d) => {
        const t = tours[d - 1]; const parts = [];
        if (d === 0) parts.push(cab ? `🚖 Pickup by <b>${esc(cab.title)}</b>` : "🚖 Arrive (no cab listed here yet)", stay ? `🏨 Check in at <b>${esc(stay.title)}</b>` : "");
        if (t) parts.push(`🧳 <b>${esc(t.title)}</b>`); else if (d > 0) parts.push(`🧭 Explore ${esc(p.city)} locally${cab ? " with your cab" : ""}`);
        if (d === p.days - 1 && stay && d > 0) parts.push("🏁 Check out and return");
        return `<li style="margin:8px 0"><b>Day ${d + 1}:</b> ${parts.filter(Boolean).join(" · ")}</li>`; }).join("");
      const ids = [cab, stay, ...tours].filter(Boolean).map(i => i.id);
      out = (cab || stay || tours.length) ? `<div class="panel" style="margin-top:16px"><h3 style="margin-top:0">Your ${p.days}-day plan for ${esc(p.city)} · ${p.pax} people</h3><ul style="padding-left:18px;margin:0">${dayRows}</ul>
        <p style="margin:12px 0 4px"><b>Estimate:</b> ${stay ? `stay ${fmtMoney(stayAmt)} (${nights} night × ${rooms} room) · ` : ""}${tours.length ? `tours ${fmtMoney(tourAmt)} · ` : ""}${cab ? `cab ${fmtMoney(cab.price)}/${esc(cab.unit)} (agency quotes km)` : ""}</p>
        <p style="font-size:20px;margin:4px 0"><b>${fmtMoney(stayAmt + tourAmt)}</b> <small style="color:var(--mut)">+ cab fare</small></p>
        <button class="btn pri" onclick='planToCart(${JSON.stringify(ids)})'>🧳 Put this plan in my trip cart</button></div>`
        : `<div class="panel" style="margin-top:16px">No listings in “${esc(p.city)}” yet. <button class="btn pri sm" onclick="setDockTab('callback');nav('home')">📞 Request a callback</button></div>`;
    }
    return `<section class="sec wrap"><div class="sec-head"><div><h2>🗺️ ${T("navPlanner")}</h2><p>Tell us the place, days and people — we build a day-wise plan from real cabs, stays and tours listed there, with an estimate.</p></div></div>
      <form class="dock" onsubmit="makePlan(event)"><div class="dock-form" style="grid-template-columns:1.5fr .7fr .7fr 1fr auto">
        <div class="field"><label for="pl_c">Where</label><input id="pl_c" list="pl_cl" required value="${esc(p.city)}" placeholder="Ujjain"><datalist id="pl_cl">${cities.map(c => `<option value="${esc(c)}">`).join("")}</datalist></div>
        <div class="field"><label for="pl_d">Days</label><input id="pl_d" type="number" min="1" max="10" value="${p.days}"></div>
        <div class="field"><label for="pl_p">People</label><input id="pl_p" type="number" min="1" max="50" value="${p.pax}"></div>
        <div class="field"><label for="pl_s">Style</label><select id="pl_s"><option value="budget" ${p.style === "budget" ? "selected" : ""}>Budget</option><option value="comfort" ${p.style === "comfort" ? "selected" : ""}>Comfort (best rated)</option></select></div>
        <button class="btn pri" type="submit">✨ Make plan</button></div></form>${out}</section>`;
  }
  window.makePlan = e => { e.preventDefault(); S.plan = { city: $("#pl_c").value.trim(), days: Math.max(1, Math.min(10, +$("#pl_d").value || 1)), pax: Math.max(1, +$("#pl_p").value || 1), style: $("#pl_s").value }; render(); };
  window.planToCart = ids => { ids.forEach(id => { if (!S.cart.includes(id)) S.cart.push(id); }); saveCart(); nav("cart"); };

  /* my account: bookings (pay online, review), saved, trip requests, alerts */
  function renderAccount() {
    if (!S.me) return `<section class="sec wrap">${needLogin("see your bookings")}</section>`;
    const tabs = [["bk", "🧾 My bookings"], ["saved", "♥ Saved & price alerts"], ["trips", "🧳 Trip requests"], ["notes", "🔔 Alerts"], ["apps", "💼 Job applications"], ["tables", "🍽️ Table bookings"], ["visa", "🛂 Visa"], ["refer", "🎁 Refer friends"]];
    setTimeout(loadAcct, 0);
    return `<section class="sec wrap"><div class="sec-head"><div><h2>👤 ${esc(S.me.name || "")}</h2><p>Your bookings, payments, reviews, saved places and alerts.</p></div><div style="display:flex;gap:8px;flex-wrap:wrap">${S.me.role !== "customer" ? '<a class="btn pri sm" href="crm/">📊 Open Partner CRM</a>' : '<a class="btn sm" href="cabs.html#trips">Live trips & SOS</a>'}<button class="btn sm" onclick="editMyProfile()">Network profile</button><button class="btn sm" onclick="logoutUser()">Log out</button></div></div>
      ${S.phv && S.phv.in && !S.phv.verified ? `<div class="panel" style="border-left:4px solid #f5b400;margin-bottom:14px"><b>📱 Verify your mobile number</b><p style="margin:4px 0 8px;color:var(--mut);font-size:13.5px">${S.phv.code_sent ? "The 99yatra team sent you a 6-digit code on WhatsApp. Enter it here." : "Your account is open. Within 3 days the 99yatra team will send a code on WhatsApp to confirm your number."}</p><div style="display:flex;gap:8px;flex-wrap:wrap"><input id="phc" inputmode="numeric" maxlength="6" placeholder="6-digit code" style="max-width:160px"><button class="btn pri sm" onclick="phVerify()">Verify</button></div></div>` : ""}
      <div style="display:flex;gap:6px;flex-wrap:wrap;margin-bottom:14px">${tabs.map(([k, l]) => `<button class="btn sm ${S.acct === k ? "pri" : ""}" onclick="S_acct('${k}')">${l}</button>`).join("")}</div><div id="acctBox"><div class="panel" style="color:var(--mut)">Loading…</div></div></section>`;
  }
  window.S_acct = k => { S.acct = k; render(); };
  window.phVerify = async () => { try { await api("ph_verify", null, { code: $("#phc").value }); S.phv.verified = 1; toast("✅ Number verified."); render(); } catch (e) { toast(e.message); } };
  const pill = s => `<span class="st-pill ${/complet|paid|verified|hired|shortlist|confirm/.test(s) ? "st-ok" : /cancel|reject|declin/.test(s) ? "st-bad" : "st-wait"}">${esc(s)}</span>`;
  async function loadAcct() {
    const box = $("#acctBox"); if (!box) return; let h = "";
    try {
      if (S.acct === "bk") { const l = await api("my_bookings"); S._bk = l;
        h = l.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Booking</th><th>Date</th><th>Amount</th><th>Status</th><th></th></tr></thead><tbody>${l.map((b, i) => `<tr><td><b>${esc(b.title)}</b><br><small style="color:var(--mut)">${b.kind} #${b.id}</small>${b.drv_ok === "approved" ? ` <span class="vbadge">✓ Verified driver</span>` : ""}${b.rentlog ? (r => `<br><small style="color:var(--mut)">🛵 Out ${esc(r[0] || "")}${r[1] ? ", " + esc(r[1]) + " km" : ""}${+r[2] ? ", deposit " + fmtMoney(r[2]) : ""}${r[3] ? ` · Back ${esc(r[3])}${r[4] ? ", " + esc(r[4]) + " km" : ""}${+r[5] ? ", extra " + fmtMoney(r[5]) : ""}${r[6] !== "" ? ", deposit returned " + fmtMoney(r[6]) : ""}${r[7] ? " · " + esc(r[7]) : ""}` : ""}</small>`)(String(b.rentlog).split("|")) : ""}</td><td>${esc(String(b.d || "").slice(0, 10))}</td><td>${fmtMoney(b.total)}${b.due ? `<br><small style="color:var(--mut)">due ${fmtMoney(b.due)}</small>` : ""}</td><td>${pill(b.status)} ${pill(b.pay_status)}</td><td style="white-space:nowrap">${b.can_pay ? `<button class="btn pri sm" onclick="payNow(${i})">💳 Pay (UPI / India)</button> ` : ""}${b.can_card ? `<button class="btn pri sm" onclick="payCard(${i})">🌍 Pay by card</button> ` : ""}${b.can_review ? `<button class="btn sm" onclick="rateBk(${i})">★ Review</button> ` : ""}${b.can_coupon ? `<button class="btn sm" onclick="couponBk(${i})">🏷️ Coupon</button> ` : ""}${b.bill ? `<a class="btn sm" target="_blank" href="y99bill.html?k=${esc(b.bill)}">🧾 Bill</a>` : ""}</td></tr>`).join("")}</tbody></table></div>` : "<div class='panel'>No bookings yet.</div>"; }
      else if (S.acct === "saved") { const l = await api("wish_list");
        h = l.length ? `<div class="grid">${l.map(w => `<article class="card"><div class="card-body"><h3>${esc(w.title)}</h3><div class="price-b"><b>${fmtMoney(w.price)}</b>${w.price < w.was ? ` <span class="st-pill st-ok">↓ was ${fmtMoney(w.was)}</span>` : ""}</div><div class="card-foot"><a class="btn pri sm" href="${esc(w.url)}">Open</a><button class="btn sm" onclick="addToCart('${{ vehicle: "v", stay: "s", tour: "t" }[w.kind]}${w.id}')">➕ Trip</button></div></div></article>`).join("")}</div><p style="font-size:12.5px;color:var(--mut)">We tell you here (and on WhatsApp when it is set up) when a saved price goes down.</p>` : "<div class='panel'>Tap ♡ on any listing to save it. You get an alert when its price drops.</div>"; }
      else if (S.acct === "trips") { const l = await api("my_combos");
        h = l.length ? l.map(c => `<div class="panel" style="margin:8px 0"><b>Trip #${c.id}</b> · ${esc(c.start_date)} · ${c.days} days · ${c.pax} people ${pill(c.status)}<ul style="margin:6px 0 0;padding-left:18px">${JSON.parse(c.items_json).map(x => `<li>${esc(x.title)} <small style="color:var(--mut)">${esc(x.city || "")}</small>${x.est ? " — " + fmtMoney(x.est) : ""}</li>`).join("")}</ul>${+c.est_total ? `<p style="margin:6px 0 0">Estimate ${fmtMoney(c.est_total)} + cab fare</p>` : ""}</div>`).join("") : "<div class='panel'>No trip requests yet. Use the 🧳 trip cart.</div>"; }
      else if (S.acct === "notes") { const d = await api("my_notes", { seen: 1 }); S.notes = 0; bell();
        h = d.list.length ? d.list.map(n => `<div class="panel" style="margin:6px 0;padding:12px">${+n.seen ? "" : "🟡 "}${esc(n.txt)} ${n.url ? `<a href="${esc(n.url)}" ${n.url[0] === "#" ? `onclick="openFromNote('${esc(n.url)}');return false"` : ""}>Open</a>` : ""}<br><small style="color:var(--mut)">${esc(n.created)}</small></div>`).join("") : "<div class='panel'>No alerts yet.</div>"; }
      else if (S.acct === "visa") { const d = await api("my_visa"), order = ["enquiry", "docs", "appointment", "submitted", "approved", "delivered"];
        h = d.list.length ? d.list.map(v => { const cl = JSON.parse(v.checklist || "{}"), k = Object.keys(cl), at = order.indexOf(v.status);
          return `<div class="panel" style="margin:8px 0"><b>${esc(v.country)} — ${esc(v.vtype)}</b> · ${esc(v.org)} ${pill(d.steps[v.status] || v.status)}
          ${at >= 0 ? `<div style="display:flex;gap:4px;margin:10px 0">${order.map((o, j) => `<div title="${esc(d.steps[o])}" style="flex:1;height:6px;border-radius:3px;background:${j <= at ? "#f5b400" : "rgba(127,127,127,.25)"}"></div>`).join("")}</div>` : ""}
          ${v.cnote ? `<p style="margin:6px 0">💬 ${esc(v.cnote)}</p>` : ""}${k.length ? `<small style="color:var(--mut)">Documents: ${k.map(x => (cl[x] ? "✅ " : "⬜ ") + esc(x)).join(" · ")}</small>` : ""}
          ${v.pub_phone ? `<p style="margin:8px 0 0"><a class="btn sm" href="tel:${esc(v.pub_phone)}">📞 Call consultant</a></p>` : ""}</div>`; }).join("") : `<div class="panel">No visa or passport applications. <a href="#" onclick="nav('visa');return false">Find a consultant</a></div>`; }
      else if (S.acct === "tables") { const l = await api("my_tables");
        h = l.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Restaurant</th><th>Date</th><th>People</th><th>Status</th></tr></thead><tbody>${l.map(t => `<tr><td><a href="restaurant.html?r=${encodeURIComponent(t.slug || "")}">${esc(t.name)}</a></td><td>${esc(t.day)} ${esc(t.tm)}</td><td>${t.people}</td><td>${pill(t.status)}</td></tr>`).join("")}</tbody></table></div>` : `<div class="panel">No table bookings yet. <a href="#" onclick="S.cat='food';nav('home');return false">See restaurants</a></div>`; }
      else if (S.acct === "refer") { const d = await api("ref_me");
        h = `<div class="panel"><h3 style="margin-top:0">🎁 Invite friends to 99yatra</h3><p>Share your link. When a friend signs up with it and takes their first trip${d.reward ? `, you get <b>${esc(d.reward)}</b>` : ", you get a thank-you from the 99yatra team"}.</p>
          <div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center"><code style="padding:8px 12px;border:1px solid var(--line);border-radius:10px">${esc(d.link)}</code>
          <button class="btn sm" onclick="navigator.clipboard&&navigator.clipboard.writeText('${esc(d.link)}').then(()=>toast('Link copied'))">Copy</button>
          <a class="btn pri sm" target="_blank" rel="noopener" href="https://wa.me/?text=${encodeURIComponent("Book cabs, hotels and tours directly with local agencies on 99yatra: " + d.link)}">Share on WhatsApp</a></div>
          <p style="margin:12px 0 0">Friends joined: <b>${d.joined}</b> · First trip done: <b>${d.qualified}</b></p></div>`; }
      else if (S.acct === "apps") { const l = await api("my_apps"); h = l.length ? `<div class="tbl-wrap"><table class="tbl"><thead><tr><th>Job</th><th>Company</th><th>Status</th></tr></thead><tbody>${l.map(a => `<tr><td>${esc(a.title)}</td><td>${esc(a.org)}</td><td>${pill(a.status)}</td></tr>`).join("")}</tbody></table></div>` : "<div class='panel'>No applications yet. <a href='#' onclick=\"nav('jobs');return false\">See jobs</a></div>"; }
    } catch (e) { h = `<div class="panel">${esc(e.message)}</div>`; }
    box.innerHTML = h;
  }
  window.openFromNote = u => { const m = u.match(/^#job-(\d+)$/); if (m) { nav("jobs"); setTimeout(() => openJob(+m[1]), 400); } };
  window.rateBk = i => { const b = S._bk[i];
    showModal("★ Review: " + esc(b.title), `<div class="field"><label for="rv_s">Stars</label><select id="rv_s"><option value="5">★★★★★ Excellent</option><option value="4">★★★★ Good</option><option value="3">★★★ OK</option><option value="2">★★ Poor</option><option value="1">★ Bad</option></select></div><div class="field" style="margin-top:10px"><label for="rv_c">What was good or bad?</label><textarea id="rv_c" rows="3" maxlength="300"></textarea></div><p style="font-size:12.5px;color:var(--mut)">Only real customers who travelled can review, so ratings stay honest.</p>`,
      `<button class="btn pri" onclick="sendRate(${i})">Submit review</button>`); };
  window.sendRate = async i => { const b = S._bk[i], r = +$("#rv_s").value, c = $("#rv_c").value;
    try { await api(b.kind === "cab" ? "review" : b.kind === "stay" ? "stay_review" : "tour_review", null, { id: b.id, rating: r, clean: r, comment: c }); modal.close(); toast("Thank you for the review!"); loadAcct(); } catch (e) { toast(e.message); } };
  window.couponBk = i => { const b = S._bk[i];
    showModal("🏷️ Coupon code", `<div class="field"><label for="cp_c">Coupon from ${esc(b.title)}'s partner</label><input id="cp_c" maxlength="20" style="text-transform:uppercase"></div>`, `<button class="btn pri" onclick="sendCoupon(${i})">Apply</button>`); };
  window.sendCoupon = async i => { try { const r = await api("bk_coupon", null, { kind: S._bk[i].kind, id: S._bk[i].id, code: $("#cp_c").value }); modal.close(); toast("Coupon applied: " + fmtMoney(r.off) + " off."); loadAcct(); } catch (e) { toast(e.message); } };
  window.payCard = async i => { const b = S._bk[i]; try { const r = await api("stripe_order", null, { kind: b.kind, id: b.id }); location.href = r.url; } catch (e) { toast(e.message); } };
  { const sid = new URLSearchParams(location.search).get("stripe"); if (sid) setTimeout(async () => { try { await api("stripe_check", null, { session: sid }); toast("✅ Card payment received."); } catch (e) { toast(e.message); } history.replaceState(null, "", location.pathname + "#account"); if (S.view === "account") render(); }, 1500); }
  window.payNow = async i => { const b = S._bk[i];
    try {
      if (!window.Razorpay) await new Promise((ok, no) => { const s = document.createElement("script"); s.src = "https://checkout.razorpay.com/v1/checkout.js"; s.onload = ok; s.onerror = () => no(new Error("Could not open payment. Check your internet.")); document.head.appendChild(s); });
      const o = await api("pay_order", null, { kind: b.kind, id: b.id });
      new Razorpay({ key: o.key, order_id: o.order_id, amount: o.amount, currency: "INR", name: o.name, description: o.desc, prefill: { name: o.uname, contact: o.phone }, theme: { color: "#f5b400" },
        handler: async r => { try { await api("pay_verify", null, { order_id: r.razorpay_order_id, payment_id: r.razorpay_payment_id, signature: r.razorpay_signature }); toast("✅ Payment received."); loadAcct(); } catch (e) { toast(e.message); } } }).open();
    } catch (e) { toast(e.message); } };
  function bell() { const b = $("#bellBtn"); if (!b) return; b.hidden = !S.me; b.textContent = "🔔" + (S.notes ? " " + S.notes : ""); }
  window.openMore = () => showModal("More", `<div style="display:grid;gap:8px">
    <button class="btn" onclick="document.getElementById('modal').close();nav('groups')">🧭 Trip groups — find people for your trip</button>
    <button class="btn" onclick="document.getElementById('modal').close();nav('jobs')">💼 ${T("navJobs")} — candidates &amp; employers</button>
    <button class="btn" onclick="document.getElementById('modal').close();nav('network')">🤝 ${T("navNet")} — agencies, hotels, drivers</button>
    <button class="btn" onclick="document.getElementById('modal').close();nav('translator')">🌐 ${T("navTrans")}</button>
    <a class="btn" href="social.html">📰 Feed &amp; Reels</a><a class="btn" href="social.html#dm">💬 Chat</a>
    <a class="btn" href="guidelines.html">🛡️ Trust &amp; Safety</a><a class="btn" href="crm/">📊 CRM &amp; Accounts</a><a class="btn" href="https://crm.threadlineb2b.in/" target="_blank" rel="noopener">📒 Try Threadline One — CRM + accounting + GPS field team</a>
    <a class="btn" href="app.html">📲 Get the apps (Customer & Partner)</a>
    <a class="btn" href="partner.html">🏢 List your agency</a><a class="btn" href="host.html">🏨 List your stay</a></div>`);
  window.openBell = () => { S.acct = "notes"; nav("account"); };
  async function loadNotes() { if (!S.me) return; try { S.notes = (await api("my_notes")).n; } catch (e) {} bell(); }

  /* ===================== v9.6: TRIP GROUPS — find people for the same trip ===================== */
  const WHO = { anyone: "Anyone", women: "Women only", families: "Families", students: "Students" };
  S.gf = { dest: "", month: "", mine: 0 }; S.groups = null;
  async function loadGroups() { try { S.groups = await api("tg_list", S.gf.mine ? { mine: 1 } : { dest: S.gf.dest, month: S.gf.month }); } catch (e) { S.groups = []; toast(e.message); } render(); }
  function renderGroups() {
    if (S.groups === null) { loadGroups(); return `<section class="sec wrap"><div class="panel" style="text-align:center;color:var(--mut)">Loading trip groups…</div></section>`; }
    return `<section class="sec wrap"><div class="sec-head"><div><h2>🧭 Trip groups</h2><p>Find people going to the same place on the same dates. Share the cab, stay and the fun.</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">${S.me ? `<button class="btn sm ${S.gf.mine ? "pri" : ""}" onclick="S_gmine()">My groups</button>` : ""}<button class="btn pri sm" onclick="newGroup()">＋ Start a group</button></div></div>
      <form class="dock" style="margin-bottom:16px" onsubmit="groupSearch(event)"><div class="dock-form" style="grid-template-columns:1.5fr 1fr auto">
        <div class="field"><label for="gq">Where to?</label><input id="gq" value="${esc(S.gf.dest)}" placeholder="Ujjain, Manali, Goa…"></div>
        <div class="field"><label for="gm">Month</label><input id="gm" type="month" value="${esc(S.gf.month)}"></div>
        <button class="btn pri" type="submit">🔍 Find groups</button></div></form>
      <div class="grid">${S.groups.length ? S.groups.map(g => `<article class="card"><div class="card-body">
        <div class="card-top"><h3>${esc(g.title)}</h3><span class="st-pill ${+g.joined >= +g.seats ? "st-bad" : "st-ok"}">${+g.joined}/${g.seats} joined</span></div>
        <div style="font-size:13px;color:var(--mut)">📍 ${g.from_city ? esc(g.from_city) + " → " : ""}${esc(g.dest)} · 📅 ${esc(g.start_date)}${g.end_date ? " – " + esc(g.end_date) : ""}</div>
        <div class="chips">${g.who !== "anyone" ? `<span class="chip">${esc(WHO[g.who] || g.who)}</span>` : ""}${+g.budget ? `<span class="chip">~${fmtMoney(g.budget)} / person</span>` : ""}${g.mode ? `<span class="chip">${esc(g.mode)}</span>` : ""}<span class="chip">Host: ${esc(String(g.host).split(" ")[0])}${+g.verified ? " ✓" : ""}</span></div>
        <div class="card-foot"><span>${+g.mine ? `<span class="st-pill st-ok">Your group</span>` : g.my ? `<span class="st-pill ${g.my === "accepted" ? "st-ok" : "st-wait"}">${esc(g.my)}</span>` : ""}</span><button class="btn pri sm" onclick="openGroup(${g.id})">${+g.mine || g.my === "accepted" ? "Open" : "View & join"}</button></div></div></article>`).join("")
        : `<div class="panel" style="grid-column:1/-1;text-align:center">No group for this yet. <button class="btn pri sm" onclick="newGroup()">Start the first one</button></div>`}</div>
      <div class="panel" style="margin-top:16px;font-size:13.5px">🛡️ <b>Stay safe:</b> the host accepts each person; phone numbers show only inside the group. Meet first in a public place, share your trip with family, and use the 🆘 SOS in your trip. Report anyone who behaves badly.</div></section>`;
  }
  window.groupSearch = e => { e.preventDefault(); S.gf = { dest: $("#gq").value.trim(), month: $("#gm").value, mine: 0 }; S.groups = null; render(); };
  window.S_gmine = () => { S.gf.mine = S.gf.mine ? 0 : 1; S.groups = null; render(); };
  window.newGroup = (g) => { if (!S.me) { location.href = loginTo("index.html#groups"); return; } g = g || {};
    const t = new Date(Date.now() + 864e5).toISOString().slice(0, 10);
    showModal(g.id ? "Edit trip group" : "🧭 Start a trip group", `<div style="display:grid;gap:10px">
      <div class="field"><label for="tg_t">Title</label><input id="tg_t" maxlength="100" value="${esc(g.title || "")}" placeholder="Weekend Ujjain–Omkareshwar darshan"></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div class="field"><label for="tg_f">From</label><input id="tg_f" maxlength="80" value="${esc(g.from_city || "")}" placeholder="Indore"></div><div class="field"><label for="tg_d">To</label><input id="tg_d" maxlength="80" value="${esc(g.dest || "")}" placeholder="Ujjain"></div></div>
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px"><div class="field"><label for="tg_s">Start</label><input id="tg_s" type="date" min="${t}" value="${esc(g.start_date || t)}"></div><div class="field"><label for="tg_e">End</label><input id="tg_e" type="date" value="${esc(g.end_date || "")}"></div></div>
      <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px"><div class="field"><label for="tg_n">People needed</label><input id="tg_n" type="number" min="1" max="50" value="${+g.seats || 4}"></div><div class="field"><label for="tg_b">Budget / person ₹</label><input id="tg_b" type="number" min="0" value="${+g.budget || ""}"></div><div class="field"><label for="tg_m">Travel by</label><input id="tg_m" maxlength="20" value="${esc(g.mode || "")}" placeholder="Cab / bus / bike"></div></div>
      <div class="field"><label for="tg_w">Who can join</label><select id="tg_w">${Object.entries(WHO).map(([k, l]) => `<option value="${k}" ${g.who === k ? "selected" : ""}>${l}</option>`).join("")}</select></div>
      <div class="field"><label for="tg_a">Plan & details (no phone numbers)</label><textarea id="tg_a" rows="3" maxlength="800">${esc(g.about || "")}</textarea></div></div>`,
      `<button class="btn pri" onclick="saveGroup(${+g.id || 0})">${g.id ? "Save" : "Create group"}</button>`); };
  window.saveGroup = async id => { try { const r = await api("tg_save", null, { id, title: $("#tg_t").value, from_city: $("#tg_f").value, dest: $("#tg_d").value, start_date: $("#tg_s").value, end_date: $("#tg_e").value, seats: +$("#tg_n").value, budget: +$("#tg_b").value || 0, mode: $("#tg_m").value, who: $("#tg_w").value, about: $("#tg_a").value });
    modal.close(); toast("Group ready. Share it so people can join."); S.groups = null; render(); setTimeout(() => openGroup(r.id), 400); } catch (e) { toast(e.message); } };
  window.openGroup = async id => { try { const d = await api("tg_get", { id }), g = d.group;
    const link = location.origin + location.pathname + "#group-" + g.id;
    showModal("🧭 " + esc(g.title), `<div style="color:var(--mut);font-size:13.5px">📍 ${g.from_city ? esc(g.from_city) + " → " : ""}${esc(g.dest)} · 📅 ${esc(g.start_date)}${g.end_date ? " – " + esc(g.end_date) : ""} · ${esc(WHO[g.who] || "Anyone")}${+g.budget ? " · ~" + fmtMoney(g.budget) + "/person" : ""}${g.mode ? " · " + esc(g.mode) : ""}</div>
      ${g.about ? `<p style="white-space:pre-line">${esc(g.about)}</p>` : ""}<p style="margin:6px 0"><b>Host:</b> ${esc(g.host)}${+g.verified ? ' <span class="vbadge">✓ Verified</span>' : ""}${g.host_phone ? ` · <a href="tel:${esc(g.host_phone)}">${esc(g.host_phone)}</a>` : ""}</p>
      <h4 style="margin:12px 0 6px">Members</h4>${d.members.length ? d.members.map(m => `<div style="display:flex;justify-content:space-between;gap:8px;align-items:center;padding:6px 0;border-bottom:1px solid var(--line)"><span>${esc(m.name)}${+m.verified ? " ✓" : ""}${m.phone ? ` · <a href="tel:${esc(m.phone)}">${esc(m.phone)}</a>` : ""}${m.status !== "accepted" ? ` <span class="st-pill st-wait">${esc(m.status)}</span>` : ""}${m.note ? `<br><small style="color:var(--mut)">${esc(m.note)}</small>` : ""}</span>${d.host && m.status === "pending" ? `<span><button class="btn pri sm" onclick="decideG(${g.id},${m.user_id},1)">Accept</button> <button class="btn sm" onclick="decideG(${g.id},${m.user_id},0)">No</button></span>` : ""}</div>`).join("") : "<p style='color:var(--mut)'>Nobody yet.</p>"}
      ${d.member ? `<h4 style="margin:14px 0 6px">Group chat</h4><div style="display:flex;gap:6px"><input id="gmsg" maxlength="600" placeholder="Plan the trip…" style="flex:1"><button class="btn pri sm" onclick="sendGmsg(${g.id})">Send</button></div><div style="max-height:220px;overflow:auto;margin-top:8px">${d.msgs.map(m => `<div style="padding:6px 0;border-bottom:1px solid var(--line);font-size:13.5px"><b>${esc(m.name)}</b> <small style="color:var(--mut)">${esc(String(m.created).slice(5, 16))}</small><br>${esc(m.txt)}</div>`).join("") || "<p style='color:var(--mut)'>No messages yet.</p>"}</div>` : ""}
      ${!d.member && !d.my ? `<div class="field" style="margin-top:12px"><label for="gjn">Say hello (optional)</label><input id="gjn" maxlength="300" placeholder="Hi, I'm from Indore, 2 of us"></div>` : ""}`,
      (d.host ? `<button class="btn sm" onclick='newGroup(${JSON.stringify(g).replace(/'/g, "&#39;")})'>Edit</button><button class="btn sm" onclick="leaveG(${g.id})">${g.status === "open" ? "Close group" : "Reopen"}</button>` : d.my === "accepted" || d.my === "pending" ? `<button class="btn sm" onclick="leaveG(${g.id})">Leave</button>` : `<button class="btn pri" onclick="joinG(${g.id})">${S.me ? "Ask to join" : "Log in to join"}</button>`) +
      `<a class="btn sm" target="_blank" rel="noopener" href="https://wa.me/?text=${encodeURIComponent("Join my trip group on 99yatra: " + g.title + " " + link)}">Share</a>`);
  } catch (e) { toast(e.message); } };
  window.joinG = async id => { if (!S.me) { location.href = loginTo("index.html#group-" + id); return; } try { await api("tg_join", null, { id, note: ($("#gjn") || {}).value || "" }); toast("Request sent. The host will reply."); modal.close(); S.groups = null; render(); } catch (e) { toast(e.message); } };
  window.decideG = async (id, uid, ok) => { try { await api("tg_decide", null, { id, user_id: uid, ok }); openGroup(id); } catch (e) { toast(e.message); } };
  window.leaveG = async id => { try { const g = (S.groups || []).find(x => +x.id === id); await api("tg_leave", null, { id, reopen: g && g.status === "closed" ? 1 : 0 }); modal.close(); S.groups = null; render(); } catch (e) { toast(e.message); } };
  window.sendGmsg = async id => { try { await api("tg_msg", null, { id, txt: $("#gmsg").value }); openGroup(id); } catch (e) { toast(e.message); } };

  /* ===================== v9.7: VISA & PASSPORT ===================== */
  S.vf = { country: "", kind: "", city: "" }; S.visa = null;
  async function loadVisa() { try { S.visa = await api("vs_public", S.vf); } catch (e) { S.visa = { countries: [], list: [] }; toast(e.message); } render(); }
  function renderVisa() {
    if (S.visa === null) { loadVisa(); return `<section class="sec wrap"><div class="panel" style="text-align:center;color:var(--mut)">Loading…</div></section>`; }
    const V = S.visa;
    return `<section class="sec wrap"><div class="sec-head"><div><h2>🛂 Visa & passport</h2><p>Compare consultants for any country — service fee, government fee, time and documents — and send an enquiry. Track every step in your account.</p></div>
      <div style="display:flex;gap:8px;flex-wrap:wrap">${S.me ? `<button class="btn sm" onclick="S.acct='visa';nav('account')">My applications</button>` : ""}<a class="btn sm" href="partner.html">Are you a consultant? Join</a></div></div>
      <form class="dock" style="margin-bottom:12px" onsubmit="visaSearch(event)"><div class="dock-form" style="grid-template-columns:1.4fr 1fr 1fr auto">
        <div class="field"><label for="vq">Country or visa</label><input id="vq" list="vql" value="${esc(S.vf.country)}" placeholder="Dubai, Schengen, USA, Thailand…"><datalist id="vql">${[...new Set([...V.countries, ...Object.values(window.Y99_COUNTRIES || {}).map(x => x[0])])].map(c => `<option value="${esc(c)}">`).join("")}</datalist></div>
        <div class="field"><label for="vk">Service</label><select id="vk"><option value="">All</option><option value="visa" ${S.vf.kind === "visa" ? "selected" : ""}>Visa</option><option value="passport" ${S.vf.kind === "passport" ? "selected" : ""}>Passport</option><option value="other" ${S.vf.kind === "other" ? "selected" : ""}>Other (OCI, PCC…)</option></select></div>
        <div class="field"><label for="vc">Consultant city</label><input id="vc" value="${esc(S.vf.city)}" placeholder="Any"></div>
        <button class="btn pri" type="submit">🔍 Search</button></div></form>
      <div class="grid">${V.list.length ? V.list.map((s, i) => `<article class="card"><div class="card-body">
        <div class="card-top"><h3>${esc(s.country)} — ${esc(s.vtype)}</h3><span class="st-pill st-wait">${esc(s.kind)}</span></div>
        <div style="font-size:13px;color:var(--mut)">🏢 ${esc(s.org)}${+s.verified ? ' <span class="vbadge">✓ Verified</span>' : ""}${s.city ? " · 📍 " + esc(s.city) : ""}</div>
        <div class="chips">${s.days ? `<span class="chip">⏱ ${esc(s.days)}</span>` : ""}${String(s.docs || "").split(/\n|,/).filter(x => x.trim()).length ? `<span class="chip">📄 ${String(s.docs).split(/\n|,/).filter(x => x.trim()).length} documents</span>` : ""}</div>
        <div class="card-foot"><div class="price-b"><b>${fmtMoney(+s.fee + +s.govt_fee)}</b> <small>${+s.govt_fee ? `(${fmtMoney(s.fee)} + ${fmtMoney(s.govt_fee)} govt)` : "total"}</small></div><button class="btn pri sm" onclick="openVisa(${i})">Details & enquire</button></div></div></article>`).join("")
        : `<div class="panel" style="grid-column:1/-1;text-align:center">No consultant listed for this yet. Try another country, or ask for a callback on the home page.</div>`}</div>
      <div class="panel" style="margin-top:16px;font-size:13.5px">ℹ️ Consultants on 99yatra are independent businesses, not the government or an embassy. The visa decision is always the embassy's. For Indian passports the official site is passportindia.gov.in. Never pay in cash without a receipt, and do not post your passport number anywhere public.</div></section>`;
  }
  window.visaSearch = e => { e.preventDefault(); S.vf = { country: $("#vq").value.trim(), kind: $("#vk").value, city: $("#vc").value.trim() }; S.visa = null; render(); };
  window.openVisa = i => { const s = S.visa.list[i], docs = String(s.docs || "").split(/\n|,/).map(x => x.trim()).filter(Boolean);
    showModal("🛂 " + esc(s.country) + " — " + esc(s.vtype), `<p style="margin:0 0 6px">🏢 <b>${esc(s.org)}</b>${+s.verified ? ' <span class="vbadge">✓ Verified</span>' : ""}${s.city ? " · " + esc(s.city) : ""}</p>
      <p style="margin:0 0 6px">Service fee <b>${fmtMoney(s.fee)}</b>${+s.govt_fee ? ` + govt / embassy fee <b>${fmtMoney(s.govt_fee)}</b>` : ""}${s.days ? ` · ⏱ ${esc(s.days)}` : ""}</p>${s.note ? `<p style="color:var(--mut)">${esc(s.note)}</p>` : ""}
      ${docs.length ? `<h4 style="margin:10px 0 4px">Documents you will need</h4><ul style="margin:0;padding-left:18px">${docs.map(d => `<li>${esc(d)}</li>`).join("")}</ul>` : ""}
      ${S.me ? `<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px"><div class="field"><label for="ve_d">Travel date</label><input id="ve_d" type="date"></div><div class="field"><label for="ve_p">People</label><input id="ve_p" type="number" min="1" max="20" value="1"></div></div>
      <div class="field" style="margin-top:10px"><label for="ve_n">Question / details (no passport number)</label><input id="ve_n" maxlength="500"></div>` : needLogin("send an enquiry")}`,
      S.me ? `<button class="btn pri" onclick="sendVisa(${s.id})">Send enquiry</button>` : ""); };
  window.sendVisa = async id => { try { await api("vapp_make", null, { serv_id: id, travel_date: $("#ve_d").value, people: +$("#ve_p").value, note: $("#ve_n").value }); modal.close(); toast("Enquiry sent. The consultant will call you."); } catch (e) { toast(e.message); } };

  /* ===================== 13. ACTIONS ===================== */
  window.setDockTab = k => { S.dockTab = k; if (k !== "callback" && k !== "selfdrive") S.cat = k; else if (k === "selfdrive") S.cat = "selfdrive"; render(); };
  window.pickHomeCat = c => { S.cat = c; S.dockTab = CATEGORIES.some(x => x.id === c) ? c : S.dockTab; render(); };
  window.pickCat = c => { S.cat = c; render(); };
  window.S_resetFilter = () => { S.cat = "all"; S.dockTab = "cabs"; S.searchQ = ""; save("q", ""); render(); };
  window.S_sort = v => { S.sort = v; render(); };
  window.S_q = v => { S.searchQ = v; save("q", v); clearTimeout(S_q._t); S_q._t = setTimeout(() => { const g = $("#homeGrid"); const sg = $("#searchResultsGrid"); if (sg) sg.innerHTML = gridOf(sorted(S.listings.filter(i => catMatches(i) && matches(i))).slice(0, 24)); if (g) g.innerHTML = gridOf(sorted(S.listings.filter(i => catMatches(i) && matches(i))).slice(0, 24)); }, 200); };
  window.runDockSearch = e => {
    if (e && e.preventDefault) e.preventDefault();
    const inp = $("#dq");
    if (inp) inp.blur();
    if (document.activeElement && document.activeElement.blur) document.activeElement.blur();
    S.searchQ = inp ? inp.value.trim() : "";
    const pickedCat = ($("#dcat") && $("#dcat").value) || "all";
    S.cat = pickedCat;
    if (S.searchQ && pickedCat !== "all") {
      const hitsInCat = (S.listings || []).filter(i => catMatches(i) && matches(i));
      if (!hitsInCat.length) S.cat = "all";
    }
    save("q", S.searchQ);
    if ($("#dd")) save("date", $("#dd").value);
    if ($("#dt")) save("pax", $("#dt").value);
    render();
    const jump = () => {
      const t = document.getElementById("searchResultsSec") || document.getElementById("catAnchor");
      if (t) {
        const y = t.getBoundingClientRect().top + window.scrollY - 80;
        window.scrollTo(0, Math.max(0, y));
      }
    };
    setTimeout(jump, 60);
    setTimeout(jump, 350);
  };
    setTimeout(doScroll, 80);
    setTimeout(doScroll, 320);
  };
  window.submitCallback = async e => {
    e.preventDefault();
    const b = e.target.querySelector("button[type=submit]"); b.disabled = true;
    try {
      await api("req_create", null, { kind: $("#cbSvc").value, from: $("#cbCity").value.trim(), name: $("#cbName").value.trim(), phone: $("#cbPhone").value.trim(), website: $("#cbWeb").value });
      toast("✅ Request sent — verified local partners will call you."); e.target.reset();
    } catch (err) { toast(err.message); }
    b.disabled = false;
  };
  window.logoutUser = async () => { try { await api("logout", null, {}); } catch (e) {} S.me = null; updateHeaderUser(); toast("Logged out."); render(); };

  /* ===================== 14. TRANSLATOR ENGINE ===================== */
  window.swapTrLang = () => {
    const tmp = S.trFrom; S.trFrom = S.trTo; S.trTo = tmp;
    render();
  };

  window.usePhrase = (cat, idx) => {
    const p = (PHRASEBOOK[cat] || [])[idx];
    if (!p) return;
    $("#trIn").value = p[S.trFrom] || p.en;
    $("#trOut").value = p[S.trTo] || p.hi;
  };

  window.runLiveTranslate = async () => {
    const text = ($("#trIn").value || "").trim();
    if (!text) return toast("Type or speak a sentence first.");
    $("#trOut").value = "Translating...";
    // Offline exact phrase check first
    for (const list of Object.values(PHRASEBOOK)) {
      const hit = list.find(p => Object.values(p).some(v => v.toLowerCase() === text.toLowerCase()));
      if (hit && hit[S.trTo]) { $("#trOut").value = hit[S.trTo]; return; }
    }
    try {
      const url = `https://api.mymemory.translated.net/get?q=${encodeURIComponent(text)}&langpair=${S.trFrom}|${S.trTo}`;
      const r = await fetch(url);
      const d = await r.json();
      if (d && d.responseData && d.responseData.translatedText) {
        $("#trOut").value = d.responseData.translatedText;
      } else {
        $("#trOut").value = `[${S.trTo.toUpperCase()}] ${text}`;
      }
    } catch (e) {
      $("#trOut").value = `[Offline Preview · ${S.trTo.toUpperCase()}] ${text}`;
    }
  };

  window.speakText = (elId, langCode) => {
    const txt = ($("#" + elId).value || "").trim();
    if (!txt) return;
    if (!("speechSynthesis" in window)) return toast("Speech audio not supported in this browser.");
    const u = new SpeechSynthesisUtterance(txt);
    u.lang = (I18N[langCode] && I18N[langCode].speech) || "en-US";
    speechSynthesis.cancel();
    speechSynthesis.speak(u);
  };

  window.startVoiceInput = () => {
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SR) return toast("Voice input requires Chrome/Edge microphone access.");
    const rec = new SR();
    rec.lang = (I18N[S.trFrom] && I18N[S.trFrom].speech) || "en-IN";
    toast("🎤 Listening... speak now");
    rec.onresult = ev => {
      $("#trIn").value = ev.results[0][0].transcript;
      runLiveTranslate();
    };
    rec.start();
  };

  window.copyTr = () => {
    const txt = $("#trOut").value;
    if (!txt) return;
    navigator.clipboard && navigator.clipboard.writeText(txt).then(() => toast("📋 Copied translation!"));
  };


  /* ===================== 15. CONCIERGE CHAT (searches the live listings) ===================== */
  function addChat(cls, html) { const d = document.createElement("div"); d.className = "cm " + cls; d.innerHTML = html; $("#chatLog").appendChild(d); $("#chatLog").scrollTop = $("#chatLog").scrollHeight; }
  $("#chatFab").onclick = () => { const w = $("#chatWin"); w.hidden = !w.hidden; if (!w.hidden && !$("#chatLog").children.length) addChat("bot", "Namaste! Welcome to <b>99yatra.in</b>. Type what you need — e.g. <i>cab Ujjain</i>, <i>hostel</i>, <i>villa</i> or <i>tour</i>."); };
  $("#chatForm").onsubmit = e => {
    e.preventDefault(); const q = $("#chatInp").value.trim(); if (!q) return; $("#chatInp").value = ""; addChat("usr", esc(q));
    const words = q.toLowerCase().split(/\s+/).filter(w => w.length > 2);
    const hits = S.listings.filter(x => { const t = (x.title + " " + x.city + " " + x.cat + " " + x.desc + " " + x.agency).toLowerCase(); return words.some(w => t.includes(w)); }).slice(0, 3);
    if (hits.length) addChat("bot", `Found ${hits.length} option(s):` + hits.map(h => `<div style="margin-top:6px;padding-top:6px;border-top:1px solid var(--line)"><b>${esc(h.title)}</b> ${h.price ? `(${fmtMoney(h.price)}/${esc(h.unit)})` : ""} <a href="${esc(h.href)}">Open →</a></div>`).join(""));
    else if (q.toLowerCase().includes("translat")) addChat("bot", `<a href="#" onclick="nav('translator');return false;">Open the translator →</a>`);
    else addChat("bot", `Nothing listed for that yet. <a href="#" onclick="setDockTab('callback');nav('home');return false;">Ask for a free callback →</a> and verified partners will call you.`);
  };

  /* ===================== 16. RENDER & INIT ===================== */
  function render() {
    const app = $("#app");
    if (S.view === "home") app.innerHTML = renderHome();
    else if (S.view === "fleet" || S.view === "stays" || S.view === "tours") app.innerHTML = renderCategoryPage(S.view);
    else if (S.view === "translator") { app.innerHTML = renderTranslator(); $("#trFrom").value = S.trFrom; $("#trTo").value = S.trTo; }
    else if (S.view === "login") app.innerHTML = renderLoginPortal();
    else if (S.view === "jobs") app.innerHTML = renderJobs();
    else if (S.view === "network") app.innerHTML = renderNetwork();
    else if (S.view === "planner") app.innerHTML = renderPlanner();
    else if (S.view === "cart") app.innerHTML = renderCart();
    else if (S.view === "account") app.innerHTML = renderAccount();
    else if (S.view === "groups") app.innerHTML = renderGroups();
    else if (S.view === "visa") app.innerHTML = renderVisa();
    const hero = $("#heroSec");
    if (hero) hero.onmousemove = e => { const r = hero.getBoundingClientRect(); hero.style.setProperty("--mx", ((e.clientX - r.left) / r.width * 100) + "%"); hero.style.setProperty("--my", ((e.clientY - r.top) / r.height * 100) + "%"); };
    applyLanguage(false); updateHeaderUser();
    document.querySelectorAll(".mtab").forEach(b => b.classList.toggle("on", b.dataset.v === S.view));
  }
  async function loadAll() {
    const got = await Promise.allSettled([api("v7_catalog"), api("stay_public"), api("tour_public"), api("agency_dir"), api("me"), api("y99_home"), api("boost_live"), api("rest_public"), api("trust_public"), api("fx_get"), api("cur_map"), api("reels_public", { n: 10 }), api("news_public", { n: 3 })]);
    const ok = i => got[i].status === "fulfilled" && got[i].value;
    S.listings = [].concat((ok(0) || []).map(fromVehicle), (ok(1) || []).map(fromStay), (ok(2) || []).map(fromTour), (ok(7) || []).map(r => ({ id: "r" + r.id, cat: "food", kind: "rest", title: r.name, city: r.city || "", agency: "", slug: "",
      rating: 0, reviews: 0, verified: +r.verified === 1, price: +r.price2 || 0, unit: "for two", img: r.photo || PH.tours, tags: [r.cuisine, +r.veg ? "Pure veg" : "", +r.dishes ? r.dishes + " dishes" : ""].filter(Boolean), desc: r.hours || "", href: "restaurant.html?r=" + encodeURIComponent(r.slug || "") })));
    S.agencies = Array.isArray(ok(3)) ? ok(3) : (ok(3) && ok(3).list) || [];
    const me = ok(4); S.me = me && (me.user || (me.id ? me : null)) || null;
    S.err = got.slice(0, 3).every(g => g.status === "rejected") ? "Could not load listings right now. Please try again in a minute." : "";
    const hc = ok(5); if (hc && hc.home) { S.H = hc.home; const bar = $("#annBar"); if (+S.H.ann_on && S.H.ann_text) { $("#annText").textContent = S.H.ann_text; bar.hidden = false; } else bar.hidden = true; }
    S.reels = ok(11) || []; S.news = (ok(12) && ok(12).list) || [];
    S.trust = {}; (ok(8) || []).forEach(t => { S.trust[t.slug] = t; });
    /* currencies: admin rates (value of 1 unit in INR); listing prices are in the partner's own currency */
    { const fx = (ok(9) && ok(9).fx) || {}; S.fx = Object.assign({ INR: 1 }, fx); Object.keys(S.fx).forEach(c => { CURR[c] = { sym: CSYM[c] || c + " ", rate: 1 / S.fx[c] }; });
      const sel = $("#curSel"); if (sel && sel.options.length < Object.keys(CURR).length) { sel.innerHTML = Object.keys(CURR).map(c => `<option value="${c}">${(CSYM[c] || "").trim()} ${c}</option>`).join(""); sel.value = CURR[S.cur] ? S.cur : "INR"; }
      const cm = ok(10) || {}; S.countries = cm.countries || ["IN"];
      S.listings.forEach(i => { const m = (cm[i.id[0]] || {})[i.id.slice(1)]; i.country = m ? m[1] : "IN"; if (m && m[0] !== "INR" && S.fx[m[0]]) { i.cur = m[0]; i.price = Math.round(i.price * S.fx[m[0]]); } }); }
    S.boost = new Set((ok(6) || []).map(b => ({ vehicle: "v", stay: "s", tour: "t" }[b.kind] || "x") + b.item_id));
    /* friend's referral link: ?r=CODE is kept for 30 days and claimed after signing up */
    { const r = new URLSearchParams(location.search).get("r"); if (r) save("ref", { c: r, t: Date.now() }); const rf = load("ref", null);
      if (S.me && rf && Date.now() - rf.t < 30 * 864e5) api("ref_claim", null, { code: rf.c }).then(() => save("ref", null)).catch(() => {}); }
    if (S.me) try { S.phv = await api("ph_status"); } catch (e) {}
    S.loading = false; render(); saveCart(); loadNotes();
  }
  $("#langSel").onchange = e => { S.lang = e.target.value; applyLanguage(true); render(); };
  $("#curSel").value = S.cur;
  $("#curSel").onchange = e => { S.cur = e.target.value; save("cur", S.cur); render(); };
  $("#themeBtn").onclick = () => { S.theme = S.theme === "dark" ? "light" : "dark"; applyTheme(); };
  applyTheme();
  { const h = location.hash; if (h === "#jobs" || /^#job-\d+$/.test(h)) S.view = "jobs"; else if (["#network", "#planner", "#cart", "#account", "#groups", "#visa"].includes(h)) S.view = h.slice(1); else if (/^#group-\d+$/.test(h)) S.view = "groups"; }
  render(); loadAll();
  { const m = location.hash.match(/^#job-(\d+)$/); if (m) setTimeout(() => openJob(+m[1]), 600); const g = location.hash.match(/^#group-(\d+)$/); if (g) setTimeout(() => openGroup(+g[1]), 900); }
})();
