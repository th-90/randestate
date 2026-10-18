/**
 * Single-file i18n: one flat dot-namespaced dictionary + a module-level store.
 * No Context, no provider, no dependency. Components only re-render on a
 * language toggle if they call useI18n() (it subscribes via
 * useSyncExternalStore); t() reads module state directly, so it is also safe
 * to call from non-React code (usePageTitle, format.js, api.js).
 */
import { useSyncExternalStore } from 'react';

const STORAGE_KEY = 'randestate.lang';

const ar = {
  // Site
  'site.name': 'شركة رند للإستثمار العقاري و تطويره',
  'site.tagline': 'الأراضي في الأردن',
  'site.address': 'الصويفية - مجمع فرح التجاري - الطابق الثاني\nص.ب 37 عمان 11831 الأردن',

  // Language toggle (endonyms + aria-labels; the aria-label is rendered in the
  // *current* language, the visible text in the *target* language)
  'lang.nameEnglish': 'English',
  'lang.nameArabic': 'عربي',
  'lang.switchToEn': 'تبديل اللغة إلى الإنجليزية',
  'lang.switchToAr': 'تبديل اللغة إلى العربية',

  // Theme toggle (icon-only; the state is announced by aria-pressed, so the
  // label names the state rather than the action)
  'theme.label': 'الوضع الداكن',

  // Navigation / header
  'nav.home': 'الرئيسية',
  'nav.properties': 'الأراضي',
  'nav.listLand': 'عرض أرض',
  'nav.request': 'أبحث عن أرض',
  'nav.contact': 'اتصل بنا',
  'nav.primary': 'التنقل الرئيسي',
  'nav.openMenu': 'فتح القائمة',
  'nav.closeMenu': 'إغلاق القائمة',

  // Page titles
  'page.home': 'الرئيسية',
  'page.listings': 'الأراضي',
  'page.contact': 'اتصل بنا',
  'page.entrust': 'عرض أرض للبيع',
  'page.request': 'أبحث عن أرض',
  'page.notFound': 'الصفحة غير موجودة',

  // Shared
  'common.loading': 'جارٍ التحميل…',
  'common.all': 'الكل',
  'common.jordan': 'الأردن',
  'common.submitting': 'جارٍ الإرسال…',
  'common.send': 'إرسال',

  // Accessibility labels
  'a11y.skipToContent': 'تخطي إلى المحتوى',
  'a11y.prevImage': 'الصورة السابقة',
  'a11y.nextImage': 'الصورة التالية',
  'a11y.imageGallery': 'معرض الصور',
  'a11y.imageOf': 'الصورة {i} من {n}',
  'a11y.pagination': 'ترقيم الصفحات',
  'a11y.prevPage': 'الصفحة السابقة',
  'a11y.nextPage': 'الصفحة التالية',
  'a11y.breadcrumb': 'مسار التنقل',

  // Property attribute labels (shared by card, detail and forms)
  'label.area': 'المساحة',
  'label.bedrooms': 'غرف النوم',
  'label.bathrooms': 'الحمامات',
  'label.plotNumber': 'رقم القطعة',
  'label.landType': 'نوع الأرض',
  'label.governorate': 'المحافظة',
  'label.district': 'المنطقة',
  'label.village': 'القرية',
  'label.basin': 'الحوض',
  'label.neighborhood': 'الحي',

  // Listings filter bar
  'filter.form': 'تصفية الأراضي',
  'filter.search': 'بحث',
  'filter.searchPlaceholder': 'عنوان، منطقة، حي، رقم قطعة…',
  'filter.governorate': 'المحافظة',
  'filter.district': 'المنطقة',
  'filter.village': 'القرية',
  'filter.basin': 'الحوض',
  'filter.price': 'السعر (د.أ)',
  'filter.min': 'الحد الأدنى',
  'filter.max': 'الحد الأقصى',
  'filter.sort': 'الترتيب',
  'filter.reset': 'إعادة تعيين',
  'filter.selectedCount': 'تم تحديد {count}',
  'filter.typeLabel': 'نوع الأرض: {value}',

  // Sort options
  'sort.newest': 'الأحدث',
  'sort.oldest': 'الأقدم',
  'sort.priceAsc': 'السعر: من الأقل',
  'sort.priceDesc': 'السعر: من الأعلى',
  'sort.sizeAsc': 'المساحة: من الأصغر',
  'sort.sizeDesc': 'المساحة: من الأكبر',
  'sort.popular': 'الأكثر مشاهدة',

  // Home
  'home.hero':
    'ابحث عن الأراضي السكنية والتجارية والزراعية في جميع محافظات الأردن، أو اعرض أرضك للبيع من خلالنا.',
  'home.browse': 'تصفح الأراضي',
  'home.listForSale': 'عرض أرض للبيع',
  'home.findLand': 'أبحث عن أرض',
  'home.featuredHeading': 'أراضٍ مميزة',
  'home.viewAll': 'عرض الكل',
  'home.featuredError': 'تعذر تحميل الأراضي المميزة. حاول مرة أخرى لاحقاً.',
  'home.noFeatured': 'لا توجد أراضٍ مميزة حالياً.',

  // Listings results
  'listings.error': 'تعذر تحميل النتائج. حاول مرة أخرى لاحقاً.',
  'listings.outOfRange': 'هذه الصفحة تجاوزت نطاق النتائج. انتقل إلى آخر صفحة متاحة.',
  'listings.goToPage': 'الانتقال إلى الصفحة {page}',
  'listings.noResults': 'لا توجد نتائج مطابقة',
  'listings.tryBroaden': 'جرّب توسيع نطاق البحث أو إزالة بعض التصفية.',
  'listings.results': 'نتيجة',
  'listings.updating': 'جارٍ التحديث…',

  // Property detail
  'detail.heading': 'تفاصيل الأرض',
  'detail.unavailable': 'هذه الأرض غير متوفرة',
  'detail.backToListings': 'العودة إلى الأراضي',
  'detail.description': 'الوصف',
  'detail.type': 'النوع:',
  'detail.views': 'المشاهدات',
  'detail.published': 'تاريخ النشر',
  'detail.interested': 'مهتم بهذه الأرض؟',
  'detail.contactCta': 'تواصل معنا وسنعاود الاتصال بك في أقرب وقت.',
  'detail.contact': 'اتصل بنا',
  'detail.map': 'الموقع على الخريطة',
  'detail.openInMaps': 'فتح في خرائط جوجل',

  // Contact page
  'contact.intro': 'أرسل استفسارك وسنعاود الاتصال بك.',
  'contact.success': 'شكراً لتواصلك معنا. سنرد عليك في أقرب وقت.',

  // Entrust (list your land)
  'entrust.intro': 'املأ النموذج وسيتواصل معك فريقنا لتقييم الأرض.',
  'entrust.success': 'تم استلام عرضك بنجاح. سيتواصل معك فريقنا قريباً.',
  'entrust.submit': 'إرسال العرض',

  // Property request (find land)
  'request.intro': 'حدد ما تبحث عنه وسنعاود الاتصال بك بالعروض المناسبة.',
  'request.success': 'تم استلام طلبك بنجاح. سنبحث عن الأرض المناسبة لك.',
  'request.submit': 'إرسال الطلب',

  // Lead form fields (shared by contact / entrust / request / newsletter)
  'form.firstName': 'الاسم الأول',
  'form.lastName': 'اسم العائلة',
  'form.email': 'البريد الإلكتروني',
  'form.phone': 'رقم الهاتف',
  'form.phoneOptional': 'رقم الهاتف (اختياري)',
  'form.subject': 'الموضوع',
  'form.message': 'الرسالة',
  'form.notesOptional': 'ملاحظات إضافية (اختياري)',
  'form.chooseGovernorate': 'اختر المحافظة…',
  'form.chooseDistrict': 'اختر المنطقة…',
  'form.chooseVillage': 'اختر القرية…',
  'form.chooseBasin': 'اختر الحوض…',
  'form.chooseType': 'اختر النوع…',
  'form.size': 'المساحة (م²)',
  'form.areaHint': '≈ {value} دونم',
  'form.plotNumberPlaceholder': 'مثال: 15/55',
  'form.description': 'وصف الأرض',
  'form.descriptionPlaceholder': 'الموقع، الحدود، الخدمات المتوفرة…',
  'form.minPrice': 'السعر الأدنى',
  'form.maxPrice': 'السعر الأقصى',
  'form.minSize': 'المساحة الأدنى',
  'form.maxSize': 'المساحة القصوى',
  'form.priceRange': 'نطاق السعر (د.أ)',
  'form.sizeRange': 'نطاق المساحة (م²)',

  // Lead submit fallback (backend messages arrive localized from the API)
  'lead.formError': 'حدث خطأ غير متوقع. حاول مرة أخرى.',

  // Footer
  'footer.quickLinks': 'روابط سريعة',
  'footer.getInTouch': 'تواصل معنا',
  'footer.newsletter': 'النشرة البريدية',
  'footer.newsletterLabel': 'النشرة البريدية — كن أول من يعرف عن الأراضي الجديدة',
  'footer.emailPlaceholder': 'بريدك الإلكتروني',
  'footer.subscribe': 'اشترك',
  'footer.subscribed': 'تم الاشتراك بنجاح.',

  // Property card
  'card.featured': 'مميز',

  // Units (locale-aware; rendered outside the .num LTR isolate — see format.js)
  'unit.jod': 'د.أ',
  'unit.m2': 'م²',
  'unit.dunam': 'دونم',

  // Error boundary / 404
  'error.unexpected': 'حدث خطأ غير متوقع',
  'error.reloadPrompt': 'أعد تحميل الصفحة أو حاول مرة أخرى لاحقاً.',
  'error.reload': 'إعادة تحميل الصفحة',
  'error.backHome': 'العودة إلى الرئيسية',
};

/** Every key the app may render; en must mirror it key-for-key. */
const en = {
  // Site
  'site.name': 'Rand Real Estate Development Company',
  'site.tagline': 'Land in Jordan',
  'site.address': 'Swefiyeh - Farah Bld. - 2nd Floor\nP.O.Box 37 Amman 11831 Jordan',

  // Language toggle
  'lang.nameEnglish': 'English',
  'lang.nameArabic': 'عربي',
  'lang.switchToEn': 'Switch language to English',
  'lang.switchToAr': 'Switch language to Arabic',

  // Theme toggle (state label; announced with aria-pressed)
  'theme.label': 'Dark mode',

  // Navigation / header
  'nav.home': 'Home',
  'nav.properties': 'Land',
  'nav.listLand': 'List land',
  'nav.request': 'Find land',
  'nav.contact': 'Contact us',
  'nav.primary': 'Main navigation',
  'nav.openMenu': 'Open menu',
  'nav.closeMenu': 'Close menu',

  // Page titles
  'page.home': 'Home',
  'page.listings': 'Land',
  'page.contact': 'Contact us',
  'page.entrust': 'List land for sale',
  'page.request': 'Find land',
  'page.notFound': 'Page not found',

  // Shared
  'common.loading': 'Loading…',
  'common.all': 'All',
  'common.jordan': 'Jordan',
  'common.submitting': 'Submitting…',
  'common.send': 'Send',

  // Accessibility labels
  'a11y.skipToContent': 'Skip to content',
  'a11y.prevImage': 'Previous image',
  'a11y.nextImage': 'Next image',
  'a11y.imageGallery': 'Image gallery',
  'a11y.imageOf': 'Image {i} of {n}',
  'a11y.pagination': 'Pagination',
  'a11y.prevPage': 'Previous page',
  'a11y.nextPage': 'Next page',
  'a11y.breadcrumb': 'Breadcrumb',

  // Property attribute labels
  'label.area': 'Area',
  'label.bedrooms': 'Bedrooms',
  'label.bathrooms': 'Bathrooms',
  'label.plotNumber': 'Plot number',
  'label.landType': 'Land type',
  'label.governorate': 'Governorate',
  'label.district': 'District',
  'label.village': 'Village',
  'label.basin': 'Basin',
  'label.neighborhood': 'Neighborhood',

  // Listings filter bar
  'filter.form': 'Filter land',
  'filter.search': 'Search',
  'filter.searchPlaceholder': 'Title, area, neighbourhood, plot number…',
  'filter.governorate': 'Governorate',
  'filter.district': 'District',
  'filter.village': 'Village',
  'filter.basin': 'Basin',
  'filter.price': 'Price (JOD)',
  'filter.min': 'Min',
  'filter.max': 'Max',
  'filter.sort': 'Sort',
  'filter.reset': 'Reset',
  'filter.selectedCount': '{count} selected',
  'filter.typeLabel': 'Land Type: {value}',

  // Sort options
  'sort.newest': 'Newest',
  'sort.oldest': 'Oldest',
  'sort.priceAsc': 'Price: low to high',
  'sort.priceDesc': 'Price: high to low',
  'sort.sizeAsc': 'Area: smallest first',
  'sort.sizeDesc': 'Area: largest first',
  'sort.popular': 'Most viewed',

  // Home
  'home.hero':
    'Find residential, commercial and agricultural land in all of Jordan’s governorates, or list your land for sale and rent.',
  'home.browse': 'Browse land',
  'home.listForSale': 'List land for sale',
  'home.findLand': 'Find land',
  'home.featuredHeading': 'Featured land',
  'home.viewAll': 'View all',
  'home.featuredError': 'Couldn’t load featured land. Please try again later.',
  'home.noFeatured': 'No featured land right now.',

  // Listings results
  'listings.error': 'Couldn’t load the results. Please try again later.',
  'listings.outOfRange': 'This page is outside the result range. Go to the last available page.',
  'listings.goToPage': 'Go to page {page}',
  'listings.noResults': 'No matching results',
  'listings.tryBroaden': 'Try widening your search or removing some filters.',
  'listings.results': 'results',
  'listings.updating': 'Updating…',

  // Property detail
  'detail.heading': 'Land details',
  'detail.unavailable': 'This land is not available',
  'detail.backToListings': 'Back to land listings',
  'detail.description': 'Description',
  'detail.type': 'Type:',
  'detail.views': 'Views',
  'detail.published': 'Date listed',
  'detail.interested': 'Interested in this land?',
  'detail.contactCta': 'Contact us and we’ll get back to you as soon as possible.',
  'detail.contact': 'Contact us',
  'detail.map': 'Location on map',
  'detail.openInMaps': 'Open in Google Maps',

  // Contact page
  'contact.intro': 'Send your enquiry and we’ll get back to you.',
  'contact.success': 'Thanks for contacting us. We’ll reply as soon as possible.',

  // Entrust (list your land)
  'entrust.intro': 'Fill in the form and our team will contact you to value the land.',
  'entrust.success': 'Your listing has been received. Our team will contact you soon.',
  'entrust.submit': 'Submit listing',

  // Property request (find land)
  'request.intro': 'Tell us what you’re looking for and we’ll get back to you with suitable listings.',
  'request.success': 'Your request has been received. We’ll look for the right land for you.',
  'request.submit': 'Submit request',

  // Lead form fields
  'form.firstName': 'First name',
  'form.lastName': 'Last name',
  'form.email': 'Email address',
  'form.phone': 'Phone number',
  'form.phoneOptional': 'Phone number (optional)',
  'form.subject': 'Subject',
  'form.message': 'Message',
  'form.notesOptional': 'Additional notes (optional)',
  'form.chooseGovernorate': 'Choose governorate…',
  'form.chooseDistrict': 'Choose district…',
  'form.chooseVillage': 'Choose village…',
  'form.chooseBasin': 'Choose basin…',
  'form.chooseType': 'Choose type…',
  'form.size': 'Area (m²)',
  'form.areaHint': '≈ {value} dunam',
  'form.plotNumberPlaceholder': 'e.g. 15/55',
  'form.description': 'Land description',
  'form.descriptionPlaceholder': 'Location, borders, available services…',
  'form.minPrice': 'Minimum price',
  'form.maxPrice': 'Maximum price',
  'form.minSize': 'Minimum area',
  'form.maxSize': 'Maximum area',
  'form.priceRange': 'Price range (JOD)',
  'form.sizeRange': 'Area range (m²)',

  // Lead submit fallback
  'lead.formError': 'Something went wrong. Please try again.',

  // Footer
  'footer.quickLinks': 'Quick links',
  'footer.getInTouch': 'Get in touch',
  'footer.newsletter': 'Newsletter',
  'footer.newsletterLabel': 'Newsletter — be the first to know about new land',
  'footer.emailPlaceholder': 'Your email address',
  'footer.subscribe': 'Subscribe',
  'footer.subscribed': 'Subscribed successfully.',

  // Property card
  'card.featured': 'Featured',

  // Units
  'unit.jod': 'JOD',
  'unit.m2': 'm²',
  'unit.dunam': 'dunam',

  // Error boundary / 404
  'error.unexpected': 'Something went wrong',
  'error.reloadPrompt': 'Reload the page or try again later.',
  'error.reload': 'Reload page',
  'error.backHome': 'Back to home',
};

const strings = { ar, en };

const subscribers = new Set();

function readStoredLang() {
  try {
    return window.localStorage.getItem(STORAGE_KEY) === 'en' ? 'en' : 'ar';
  } catch {
    return 'ar'; // default; storage can be unavailable (private mode, policy)
  }
}

let lang = readStoredLang();

function applyDocumentLang() {
  document.documentElement.lang = lang;
  document.documentElement.dir = lang === 'ar' ? 'rtl' : 'ltr';
}

// First load must honour a stored 'en' before React mounts, not only on toggle.
applyDocumentLang();

export function getLang() {
  return lang;
}

export function setLang(next) {
  if (next === lang) {
    return;
  }

  lang = next;

  try {
    window.localStorage.setItem(STORAGE_KEY, next);
  } catch {
    // Storage unavailable: keep the session language without crashing.
  }

  applyDocumentLang();

  for (const notify of subscribers) {
    notify();
  }
}

function subscribe(notify) {
  subscribers.add(notify);

  return () => {
    subscribers.delete(notify);
  };
}

/** Translate a dictionary key. `vars` fills `{name}` placeholders. */
export function t(key, vars) {
  let text = strings[lang][key];

  if (vars) {
    for (const [name, value] of Object.entries(vars)) {
      text = text.replaceAll(`{${name}}`, String(value));
    }
  }

  return text;
}

/**
 * Bilingual DB names (Governorate/Directorate/PropertyType). Thin wrapper over
 * localized() for the {name_ar, name_en} shape; Arabic is the fallback because
 * name_ar is the populated column in this database.
 */
export function localName(item) {
  return localized(item?.name_ar, item?.name_en);
}

/**
 * Bilingual value picker (DLS names, title/description, …). English only when
 * the active language is en AND an English rendering exists; Arabic is the
 * fallback because it is the populated column in this database.
 */
export function localized(ar, en) {
  return lang === 'en' && en ? en : (ar ?? '');
}

/** Subscribe a component to language changes. Re-renders it on toggle. */
export function useI18n() {
  const current = useSyncExternalStore(subscribe, getLang, getLang);

  return { lang: current, setLang, t };
}
