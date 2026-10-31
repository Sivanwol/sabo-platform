/** Mock dashboard data (Figma 725:3312 / 725:3819). Each block is typed so it can be swapped for real data. */

export type DonutSlice = { label: string; value: number; color: string };
export type InfoCell = { label: string; value: string };
export type Slide = { title: string; body: string };

export const DONUT_COLORS = {
    dark: "#152217",
    yellow: "#ffc800",
    red: "#ee2418",
    sage: "#8aa38f",
    grey: "#c9c9c9",
} as const;

export const SLIDES_SHALIACH: Slide[] = [
    {
        title: "חדש! מעכשיו אפשר לקבל פרסומי משא כבד באזור המרכז",
        body: "עדכנו את סוגי המשלוח בפרופיל כדי להתחיל לקבל פרסומים מתאימים",
    },
    {
        title: "תעריפים חדשים לשעות הערב",
        body: "משלוחים בין 18:00 ל-22:00 מקבלים תוספת אוטומטית",
    },
    {
        title: "הצטרפו לקהילת השליחים של SABO",
        body: "הזמינו חברים וקבלו הטבות על כל שליח חדש שמצטרף",
    },
    {
        title: "תחזוקת מערכת בליל שבת",
        body: "המערכת תהיה זמינה חלקית בין 02:00 ל-03:00",
    },
];

export const SLIDES_ESEK: Slide[] = [
    {
        title: "פרסום רשימת משלוחים חוסך עד 20% בעלויות",
        body: "פרסמו כמה משלוחים יחד וקבלו הצעות משליחים באזור שלכם",
    },
    {
        title: "דרגו את השליחים שלכם",
        body: "דירוג אחרי כל משלוח עוזר לשליחים הטובים להגיע אליכם",
    },
    {
        title: "הטענת קרדיט במחיר מיוחד",
        body: "הטעינו 500 קרדיט וקבלו 10% נוספים השבוע",
    },
    {
        title: "מדריך פרסום ראשון",
        body: "שלושה צעדים פשוטים לפרסום המשלוח הראשון שלכם",
    },
];

export const SHALIACH_PROFILE: InfoCell[] = [
    { label: "כלי תחבורה", value: "אופנוע קטן" },
    { label: "ערי עבודה", value: "תל אביב, רמת גן, גבעתיים" },
    { label: "טווח משקלים", value: "עד 10 ק״ג" },
    { label: "סוגי משלוח", value: "מסעדות, בלדרות" },
    { label: "תעריף מינימום למשלוח בודד", value: "₪25 לפני מע״מ" },
    { label: "שעת עבודה על הכלי שלי", value: "₪55 לפני מע״מ" },
    { label: "שעת עבודה על כלי המפרסם", value: "₪45 לפני מע״מ" },
    { label: "מינימום לפרסומי מערכת", value: "₪30 לפני מע״מ" },
];

export const ESEK_PROFILE: InfoCell[] = [
    { label: "ימים ושעות פעילות", value: "א׳–ה׳, 10:00–20:00" },
    { label: "סוגי כלי תחבורה", value: "אופנוע, רכב פרטי" },
    { label: "סוגי אריזה", value: "קרטונים, שקיות, מעטפות" },
    { label: "כתובת העסק", value: "רח׳ הרצל 12, ראשון לציון" },
];

export const BY_TYPE: DonutSlice[] = [
    { label: "משלוח בודד", value: 64, color: DONUT_COLORS.dark },
    { label: "רשימת משלוחים", value: 12, color: DONUT_COLORS.red },
    { label: "משלוחים לפי שעה", value: 8, color: DONUT_COLORS.yellow },
    { label: "משא כבד / הובלה", value: 8, color: DONUT_COLORS.sage },
    { label: "מערכת", value: 6, color: DONUT_COLORS.grey },
];

export const BY_PUBLISHER: DonutSlice[] = [
    { label: "פרחי השרון", value: 34, color: DONUT_COLORS.dark },
    { label: "פיצה רומא", value: 22, color: DONUT_COLORS.yellow },
    { label: "קפה ביאליק", value: 18, color: DONUT_COLORS.red },
    { label: "אחר", value: 24, color: DONUT_COLORS.grey },
];

export const BY_COURIER: DonutSlice[] = [
    { label: "יוסי כהן", value: 34, color: DONUT_COLORS.dark },
    { label: "דנה לוי", value: 22, color: DONUT_COLORS.yellow },
    { label: "אבי מזרחי", value: 18, color: DONUT_COLORS.red },
    { label: "אחר", value: 24, color: DONUT_COLORS.grey },
];

export const MONTHLY: Array<{ month: string; value: number }> = [
    { month: "מאי", value: 18 },
    { month: "יוני", value: 26 },
    { month: "יולי", value: 22 },
    { month: "אוגוסט", value: 31 },
    { month: "ספטמבר", value: 27 },
    { month: "אוקטובר", value: 24 },
];

export type ExposureRow = {
    initial: string;
    tone: "dark" | "yellow" | "red";
    publisher: string;
    ref: string;
    address: string;
    exposed: string;
    amount: string;
    amountNote?: string;
    countdown: string;
    waiting?: string;
};

export const EXPOSURES: ExposureRow[] = [
    {
        initial: "פ",
        tone: "dark",
        publisher: "פרחי השרון",
        ref: "#10477 · משלוח בודד",
        address: "רח׳ הרצל 12, ראשון לציון",
        exposed: "נחשף 26.10.2026, 14:20",
        amount: "₪45",
        countdown: "02:14:30",
    },
    {
        initial: "ר",
        tone: "yellow",
        publisher: "פיצה רומא",
        ref: "#10462 · רשימת משלוחים",
        address: "שד׳ רוטשילד 40, תל אביב",
        exposed: "נחשף 26.10.2026, 11:05",
        amount: "₪310",
        countdown: "05:40:12",
        waiting: "ממתין למפרסם",
    },
    {
        initial: "ק",
        tone: "red",
        publisher: "קפה ביאליק",
        ref: "#10455 · משלוחים לפי שעה",
        address: "ביאליק 7, רמת גן",
        exposed: "נחשף 25.10.2026, 18:32",
        amount: "₪55",
        amountNote: "לשעה",
        countdown: "11:02:45",
    },
];

export type OfferRow = {
    initial: string;
    tone: "dark" | "yellow" | "grey";
    publisher: string;
    ref: string;
    submitted: string;
    amount: string;
    status: "approved" | "pending" | "rejected";
    statusLabel: string;
};

export const OFFERS: OfferRow[] = [
    {
        initial: "פ",
        tone: "dark",
        publisher: "פרחי השרון",
        ref: "#10477 · משלוח בודד",
        submitted: "הוגשה 26.10.2026",
        amount: "₪45",
        status: "approved",
        statusLabel: "מאושר",
    },
    {
        initial: "ר",
        tone: "yellow",
        publisher: "פיצה רומא",
        ref: "#10462 · רשימת משלוחים",
        submitted: "הוגשה 26.10.2026",
        amount: "₪310",
        status: "pending",
        statusLabel: "טרם אושר",
    },
    {
        initial: "מ",
        tone: "grey",
        publisher: "מאפיית אורן",
        ref: "#10431 · משא כבד / הובלה",
        submitted: "הוגשה 24.10.2026",
        amount: "₪520",
        status: "rejected",
        statusLabel: "נדחה",
    },
];

export type PostCard = {
    chip: string;
    chipTone: "open" | "active" | "none" | "done";
    cancellable: boolean;
    title: string;
    ref: string;
    offers: string;
    exposures: string;
    price: string;
    primary?: boolean;
};

export const POSTS: PostCard[] = [
    {
        chip: "פתוח להצעות",
        chipTone: "open",
        cancellable: true,
        title: "רשימת משלוחים",
        ref: "#10477 · פורסם 26.10.2026, 12:10",
        offers: "6",
        exposures: "2",
        price: "₪410",
        primary: true,
    },
    {
        chip: "שליח מבצע: יוסי כהן",
        chipTone: "active",
        cancellable: false,
        title: "משלוח בודד",
        ref: "#10470 · פורסם 25.10.2026, 09:42",
        offers: "4",
        exposures: "1",
        price: "₪45",
    },
    {
        chip: "טרם נמצא שליח",
        chipTone: "none",
        cancellable: true,
        title: "משלוחים לפי שעה",
        ref: "#10466 · פורסם 24.10.2026, 16:20",
        offers: "0",
        exposures: "0",
        price: "—",
    },
    {
        chip: "שליח מבצע: אבי מזרחי",
        chipTone: "active",
        cancellable: false,
        title: "משא כבד / הובלה",
        ref: "#10459 · פורסם 22.10.2026, 11:05",
        offers: "3",
        exposures: "2",
        price: "₪520",
    },
    {
        chip: "הושלם: דנה לוי",
        chipTone: "done",
        cancellable: false,
        title: "משלוח בודד",
        ref: "#10451 · פורסם 20.10.2026, 18:30",
        offers: "5",
        exposures: "3",
        price: "₪40",
    },
    {
        chip: "הושלם: נועה פרץ",
        chipTone: "done",
        cancellable: false,
        title: "רשימת משלוחים",
        ref: "#10448 · פורסם 19.10.2026, 08:15",
        offers: "7",
        exposures: "4",
        price: "₪380",
    },
];

export const SHALIACH_META = { rating: "4.9", deliveries: 860, lastLogin: "27.10.26, 18:42" };
export const ESEK_META = {
    rating: "4.1",
    deliveries: 312,
    lastLogin: "27.10.26, 18:42",
    credit: 120,
    ratingCount: 38,
    raterExtra: 35,
};
