<?php

declare(strict_types=1);

namespace DoriBot;

/**
 * Fast, offline fuzzy medicine-name normalizer for Uzbekistan pharmacies (Latin UZ/EN + Cyrillic RU).
 * Fixes common speech-to-text mishearings and patient typos without altering unrelated drug names.
 */
final class MedicineDictionary
{
    /**
     * Each entry: [canonical_uz, canonical_ru, ...known_aliases_or_stt_mishearings]
     *
     * @var array<int, array<int, string>>
     */
    private const ENTRIES = [
        // Heart & blood pressure
        ['Kardiomagnil', 'Кардиомагнил', 'kardiomagni', 'kardiomani', 'kardiomagnili', 'kardio magnil', 'kardiomagnyl', 'kardiomagnin', 'qardiomagnil', 'кардио магнил', 'кардиомагни'],
        ['Aspirin', 'Аспирин', 'asperin', 'aspiryn', 'asprin', 'asbiri', 'aspiri', 'asbirin', 'асперим', 'асприн'],
        ['Trombo ASS', 'Тромбо АСС', 'trombo ass', 'trombo as', 'tromboass', 'тромбо ас', 'тромбоасс'],
        ['Amlodipin', 'Амлодипин', 'amlodopin', 'amlodipin', 'amlodepin', 'амлодопин'],
        ['Bisoprolol', 'Бисопролол', 'bisoprol', 'bezoprolol', 'bisaprolol', 'бисапролол'],
        ['Concor', 'Конкор', 'konkor', 'kankor', 'канкор'],
        ['Enap', 'Энап', 'enop', 'enaap'],
        ['Lozap', 'Лозап', 'lozop', 'losap'],
        ['Valsartan', 'Валсартан', 'valsarton', 'valsatan'],
        ['Olmesartan', 'Олмесартан', 'olmisartan'],
        ['Kandesartan', 'Кандесартан', 'candesartan', 'kandisartan'],
        ['Irbesartan', 'Ирбесартан', 'irbisartan'],
        ['Losartan', 'Лозартан', 'lozartan'],
        ['Telmisartan', 'Телмисартан', 'telmesartan'],
        ['Metoprolol', 'Метопролол', 'metaprolol', 'mitoprolol'],
        ['Atenolol', 'Атенолол', 'atinolol'],
        ['Karvedilol', 'Карведилол', 'carvedilol', 'karvidilol'],
        ['Digoksin', 'Дигоксин', 'digoxin', 'degoksin'],
        ['Kordaron', 'Кордарон', 'kardaron'],
        ['Amiodaron', 'Амиодарон', 'ameodaron'],
        ['Propafenon', 'Пропафенон', 'propafinon'],
        ['Verapamil', 'Верапамил', 'verapomel'],
        ['Nifedipin', 'Нифедипин', 'nifidepin'],
        ['Diltiazem', 'Дилтиазем', 'diltiyazem'],
        ['Geparin', 'Гепарин', 'heparin', 'geparen'],
        ['Varfarin', 'Варфарин', 'warfarin', 'varfaren'],
        ['Klopidogrel', 'Клопидогрел', 'clopidogrel'],
        ['Rivaroksaban', 'Ривароксабан', 'rivaroxaban'],
        ['Apiksaban', 'Апиксабан', 'apixaban'],
        ['Kardioask', 'Кардиоаск', 'cardioask'],
        ['Kardiket', 'Кардикет', 'cardiket'],
        ['Trimetazidin', 'Триметазидин', 'trimetazeden'],
        ['Preduktal', 'Предуктал', 'preductal'],
        ['Norvask', 'Норваск', 'norvasc'],
        ['Lokren', 'Локрен', 'locren'],
        ['Kandekor', 'Кандекор', 'candecor'],
        ['Mikardis', 'Микардис', 'micardis'],
        ['Liprimar', 'Липримар', 'lipitor'],
        ['Krestor', 'Крестор', 'crestor'],
        ['Fenofibrat', 'Фенофибрат', 'fenofibrate'],
        ['Mildronat', 'Милдронат', 'meldronat', 'meldranat'],
        ['Riboksin', 'Рибоксин', 'reboksin', 'ribaksin'],
        ['Sotalol', 'Соталол', 'sotalol'],
        ['Doksazozin', 'Доксазозин', 'doxazosin'],
        ['Enalapril', 'Эналаприл', 'inalapril'],
        ['Ramipril', 'Рамиприл', 'ramiprel'],
        ['Tivortin', 'Тивортин', 'tevortin'],
        ['Kardiofil', 'Кардиофил', 'cardiofil'],
        ['Prestarium', 'Престариум', 'prestaryum', 'pristarium'],
        ['Noliprel', 'Нолипрел', 'naliprel', 'noliprell'],
        ['Captopril', 'Каптоприл', 'kaptopril', 'kaptapril', 'kaptoprel'],
        ['Kapoten', 'Капотен', 'kapotin', 'kapoten'],
        ['Furosemid', 'Фуросемид', 'furasemid', 'furosimid', 'фурасемид'],
        ['Veroshpiron', 'Верошпирон', 'veroshperon', 'viroshpiron'],
        ['Indapamid', 'Индапамид', 'indopamid', 'indapamed'],
        ['Panangin', 'Панангин', 'panangen', 'panangim'],
        ['Asparkam', 'Аспаркам', 'osparkam', 'asparkom'],
        ['Nitroglitserin', 'Нитроглицерин', 'nitrogliserin', 'nitroglitseren'],
        ['Korvalol', 'Корвалол', 'karvalol', 'korvalol'],
        ['Validol', 'Валидол', 'valedol', 'valydol'],
        ['Kurantil', 'Курантил', 'kurantel', 'kurentil'],
        ['Atorvastatin', 'Аторвастатин', 'atorvostatin', 'atorvastaten'],
        ['Rosuvastatin', 'Розувастатин', 'rozuvastatin', 'rasuvastatin'],
        ['Plavix', 'Плавикс', 'plaviks', 'plaveks'],
        ['Xarelto', 'Ксарелто', 'ksarelto', 'ksareltо', 'sarelto'],
        ['Detraleks', 'Детралекс', 'detraleks', 'ditraleks'],
        ['Moxonidin', 'Моксонидин', 'moksonidin', 'maksanidin'],
        ['Lisinopril', 'Лизиноприл', 'lizinopril', 'lizenopril'],
        ['Perindopril', 'Периндоприл', 'perindapril'],
        ['Nebilet', 'Небилет', 'nibelet', 'nebilit'],
        ['Ekvator', 'Экватор', 'ekvator'],
        ['Andipal', 'Андипал', 'andepal'],
        ['Papazol', 'Папазол', 'papozol'],

        // Pain, fever, inflammation
        ['Paratsetamol', 'Парацетамол', 'paratsiya tomon', 'politsiya tomon', 'politsiya mol', 'paradze tomon', 'paratsetamol', 'paratsetomol', 'paratsitomol', 'parasetamol', 'parasitamol', 'paratsitamol', 'parasetmol', 'paracetmol', 'paracetamol', 'парасетамол', 'парацитамол'],
        ['Ibuprofen', 'Ибупрофен', 'ibuprаfen', 'ibuprafen', 'iboprofen', 'ibuprofem', 'ибупрафен'],
        ['Ibuklin', 'Ибуклин', 'ibuklen', 'eboklin'],
        ['Nurofen', 'Нурофен', 'nurofin', 'nerofen'],
        ['Nimesil', 'Нимесил', 'nemesil', 'nimesel', 'nimisil', 'нимесел'],
        ['Nise', 'Найз', 'nayz', 'naiz', 'nayze'],
        ['Analgin', 'Анальгин', 'analgen', 'anelgin', 'analge', 'analgim'],
        ['Tsitramon', 'Цитрамон', 'sitramon', 'tsitramon', 'tsitromon', 'sitramol', 'stramon', 'stramol', 'setramon', 'citramon', 'ситрамон'],
        ['Spazmalgon', 'Спазмалгон', 'spazmolyon', 'spazmolgon', 'spozmalgon'],
        ['Baralgin', 'Баралгин', 'baralgen'],
        ['Tempalgin', 'Темпалгин', 'tempalgen'],
        ['Ketanov', 'Кетанов', 'kitanov', 'ketonav'],
        ['Ketonal', 'Кетонал', 'kitonal', 'ketanol'],
        ['Diklofenak', 'Диклофенак', 'diklafenak', 'diklofinak', 'diklofenok', 'диклафенак'],
        ['Movalis', 'Мовалис', 'mavalis', 'movales'],
        ['Panadol', 'Панадол', 'panodol', 'ponadol'],
        ['Trimol', 'Тримол', 'tremol', 'trimul', 'trimo', 'trimoli', 'tirimol', 'тирмол', 'тиримол', 'тримо'],
        ['Kyupen', 'Кюпен', 'kupen', 'kyupan'],
        ['No-Shpa', 'Но-Шпа', 'no shpa', 'noshpa', 'nosh pa', 'noshba', 'no shba', 'nosba', 'но шпа', 'ношпа'],
        ['Midokalm', 'Мидокалм', 'medokalm', 'midakalm'],
        ['Sirdalud', 'Сирдалуд', 'serdalud', 'sirdalut'],
        ['Deksametazon', 'Дексаметазон', 'deksometazon', 'diksametazon'],
        ['Prednizolon', 'Преднизолон', 'pridnizolon', 'prednezolon'],
        ['Drotaverin', 'Дротаверин', 'drotavirin'],
        ['Ketorol', 'Кеторол', 'kitorol'],
        ['Ketoprofen', 'Кетопрофен', 'kitoprofen'],
        ['Meloksikam', 'Мелоксикам', 'meloxicam'],
        ['Ksefokam', 'Ксефокам', 'xefocam'],
        ['Arkoksia', 'Аркоксиа', 'arcoxia'],
        ['Dimedrol', 'Димедрол', 'dimidrol'],
        ['Ketorolak', 'Кеторолак', 'ketorolac'],
        ['Nimulid', 'Наймулид', 'nimolid'],
        ['Dikloberl', 'Диклоберл', 'dicloberl'],
        ['Aertal', 'Аэртал', 'airtal'],
        ['Artrozan', 'Артрозан', 'artrosan'],
        ['Terafleks', 'Терафлекс', 'teraflex'],
        ['Xondroksid', 'Хондроксид', 'chondroxide'],
        ['Voltaren', 'Вольтарен', 'voltoren'],
        ['Mig', 'Миг', 'mig 400'],
        ['Pentalgin', 'Пенталгин', 'pintalgin'],
        ['Kofitsil', 'Кофицил', 'koficil'],
        ['Neksium', 'Нексиум', 'nexium'],
        ['Tsitramon P', 'Цитрамон П', 'tsitramon p'],
        ['Akseler', 'Акселер'],
        ['Deksalfen', 'Дексалгин', 'deksalgin'],

        // Cold, flu, cough, throat, nose
        ['Teraflu', 'Терафлю', 'teraflyu', 'tiraflyu', 'terraflyu', 'tera flu'],
        ['Koldreks', 'Колдрекс', 'coldrex', 'kaldreks', 'koldrex'],
        ['Taylol Hot', 'Тайлол Хот', 'taylol hot', 'taylol xot', 'taylolxot', 'taylolhot'],
        ['Antigrippin', 'Антигриппин', 'antigripin', 'antigrippen'],
        ['Mukaltin', 'Мукалтин', 'mukalten', 'mokaltin'],
        ['Ambroksol', 'Амброксол', 'ambraksоl', 'ambraxol', 'ambroksal'],
        ['Lazolvan', 'Лазолван', 'lozolvan', 'lazalvan'],
        ['Bromgeksin', 'Бромгексин', 'bromgeksim', 'bramgeksin'],
        ['Sinekod', 'Синекод', 'senekod', 'sinikod'],
        ['ACC', 'АЦЦ', 'atstse', 'ats'],
        ['Gerbion', 'Гербион', 'girbion', 'gerbeyon'],
        ['Doktor Mom', 'Доктор Мом', 'doktor mom', 'doctor mom'],
        ['Rinoksil', 'Риноксил', 'renoksil', 'rinaksil'],
        ['Nazivin', 'Називин', 'nazevin', 'nozivin'],
        ['Otrivin', 'Отривин', 'atrevin', 'otreven'],
        ['Ingavirin', 'Ингавирин', 'ingaverin', 'engavirin'],
        ['Arbidol', 'Арбидол', 'arbedol', 'orbidol'],
        ['Kagotsel', 'Кагоцел', 'kagosel', 'kogotsel'],
        ['Ergoferon', 'Эргоферон', 'ergaferon', 'ergofiron'],
        ['Anaferon', 'Анаферон', 'anaferom', 'anoferon'],
        ['Viferon', 'Виферон', 'veferon', 'vifiron'],
        ['Tsikloferon', 'Циклоферон', 'sikloferon', 'tsiklaferon'],
        ['Askoril', 'Аскорил', 'askorel', 'ascoril'],
        ['Bronxolitin', 'Бронхолитин', 'bronholitin'],
        ['Linkas', 'Линкас', 'linkus'],
        ['Travisil', 'Трависил', 'travesil'],
        ['Prospan', 'Проспан', 'praspаn'],
        ['Gedeliks', 'Геделикс', 'gedelix'],
        ['Fluditek', 'Флюдитек', 'flyuditek'],
        ['Strepsils', 'Стрепсилс', 'strepsels'],
        ['Grammidin', 'Граммидин', 'gramidin'],
        ['Faringosept', 'Фарингосепт', 'farangosept'],
        ['Lizobakt', 'Лизобакт', 'lisobact'],
        ['Geksoral', 'Гексорал', 'hexoral'],
        ['Tantum Verde', 'Тантум Верде', 'tantum verde'],
        ['Kameton', 'Каметон', 'kamiton'],
        ['Ingalipt', 'Ингалипт', 'engalipt'],
        ['Akvamaris', 'Аква Марис', 'akva maris'],
        ['Akvalor', 'Аквалор', 'aqualor'],
        ['Polideksa', 'Полидекса', 'polydexa'],
        ['Izofra', 'Изофра', 'isofra'],
        ['Pinosol', 'Пиносол', 'pinasol'],
        ['Sanorin', 'Санорин', 'sanaren'],
        ['Galazolin', 'Галазолин', 'galozolin'],
        ['Naftizin', 'Нафтизин', 'naftezin'],
        ['Ksilometazolin', 'Ксилометазолин', 'xylometazoline'],
        ['Snoop', 'Снуп', 'snup'],
        ['Tizin', 'Тизин', 'tizen'],
        ['Otipaks', 'Отипакс', 'otipax'],
        ['Sofradeks', 'Софрадекс', 'sofradex'],
        ['Tobreks', 'Тобрекс', 'tobrex'],
        ['Floksal', 'Флоксал', 'floxal'],
        ['Levomitsetin', 'Левомицетин', 'levomycetin'],
        ['Tsipromed', 'Ципромед', 'cipromed'],
        ['Vizin', 'Визин', 'visine'],
        ['Korneregel', 'Корнерегель', 'corneregel'],
        ['Salbutamol', 'Сальбутамол', 'salbutomol'],
        ['Berodual', 'Беродуал', 'beradual'],
        ['Ventolin', 'Вентилин', 'ventolin'],
        ['Simbikort', 'Симбикорт', 'symbicort'],
        ['Seretid', 'Серетид', 'seretide'],
        ['Montelukast', 'Монтелукаст', 'montelucast'],
        ['Singulyar', 'Сингуляр', 'singulair'],
        ['Eufillin', 'Эуфиллин', 'eufilin'],
        ['Amiksin', 'Амиксин', 'amixin'],
        ['Lavomaks', 'Лавомакс', 'lavomax'],
        ['Remantadin', 'Ремантадин', 'rimantadin'],
        ['Tamiflu', 'Тамифлю', 'tamiflyu'],
        ['Oseltamivir', 'Осельтамивир', 'oseltamivir'],
        ['Grippferon', 'Гриппферон', 'gripferon'],
        ['Imudon', 'Имудон', 'imudom'],
        ['Bronxomunal', 'Бронхомунал', 'bronchomunal'],
        ['Izoprinozin', 'Изопринозин', 'isoprinosine'],
        ['Groprinosin', 'Гроприносин', 'groprinosine'],
        ['Orvirem', 'Орвирем', 'orvirim'],
        ['Kagotsel', 'Кагоцел'],

        // Antibiotics & antivirals
        ['Amoksitsillin', 'Амоксициллин', 'amoksisilin', 'amoksitsilin', 'amoksitsinlar', 'amoksitsin', 'amoksiklsiyalar', 'amoxicillin', 'amoksetsilin', 'амоксисилин'],
        ['Flemoksin', 'Флемоксин', 'flemoxin'],
        ['Klatsid', 'Клацид', 'klacid'],
        ['Sefazolin', 'Цефазолин', 'tsefazolin', 'cefazolin'],
        ['Sefepim', 'Цефепим', 'tsefepim', 'cefepime'],
        ['Gentamitsin', 'Гентамицин', 'gentamicin'],
        ['Amoksiklav', 'Амоксиклав', 'amoxiclav', 'amoksiklab'],
        ['Flemoklav', 'Флемоклав', 'flemoclav'],
        ['Zinnat', 'Зиннат', 'zinat'],
        ['Supraks', 'Супракс', 'suprax'],
        ['Sefiksim', 'Цефиксим', 'cefixime', 'tsefiksim'],
        ['Klaritromitsin', 'Кларитромицин', 'clarithromycin'],
        ['Eritromitsin', 'Эритромицин', 'erythromycin'],
        ['Doksisiklin', 'Доксициклин', 'doxycycline'],
        ['Klindamitsin', 'Клиндамицин', 'clindamycin'],
        ['Tsiprofloksatsin', 'Ципрофлоксацин', 'ciprofloxacin'],
        ['Ofloksatsin', 'Офлоксацин', 'ofloxacin'],
        ['Norfloksatsin', 'Норфлоксацин', 'norfloxacin'],
        ['Ornidazol', 'Орнидазол', 'ornidazole'],
        ['Linkomitsin', 'Линкомицин', 'lincomycin'],
        ['Sefotaksim', 'Цефотаксим', 'cefotaxime'],
        ['Bifiform', 'Бифиформ', 'bifiform'],
        ['Enterol', 'Энтерол', 'enterol'],
        ['Maksilak', 'Максилак', 'maxilac'],
        ['Atsipol', 'Аципол', 'acipol'],
        ['Bifidumbakterin', 'Бифидумбактерин', 'bifidum'],
        ['Laktobakterin', 'Лактобактерин'],
        ['Panzinorm', 'Панзинорм', 'panzinorm'],
        ['Ermital', 'Эрмиталь', 'ermital'],
        ['Mikrazim', 'Микразим', 'micrasim'],
        ['Gepabene', 'Гепабене', 'hepabene'],
        ['Gepamerz', 'Гепа-Мерц', 'hepa merz'],
        ['Liv-52', 'Лив-52', 'liv 52', 'liv52'],
        ['Hofitol', 'Хофитол', 'xofitol', 'chofitol'],
        ['Fosfalugel', 'Фосфалюгель', 'phosphalugel'],
        ['Maaloks', 'Маалокс', 'maalox'],
        ['Gaviskon', 'Гевискон', 'gaviscon'],
        ['Tserukal', 'Церукал', 'cerucal'],
        ['Ganaton', 'Ганатон', 'ganaton'],
        ['Itomed', 'Итомед', 'itomed'],
        ['Ezomeprazol', 'Эзомепразол', 'esomeprazole'],
        ['Lansoprazol', 'Лансопразол', 'lansoprazole'],
        ['Famotidin', 'Фамотидин', 'famotidine'],
        ['Kvamatel', 'Квамател', 'quamatel'],
        ['Bisakodil', 'Бисакодил', 'bisacodyl'],
        ['Senade', 'Сенаде', 'senade'],
        ['Gutalaks', 'Гуталакс', 'guttalax'],
        ['Forlaks', 'Форлакс', 'forlax'],
        ['Polisorb', 'Полисорб', 'polysorb'],
        ['Filtrum', 'Фильтрум', 'filtrum'],
        ['Albenda', 'Альбенда', 'albendazole'],
        ['Nemozol', 'Немозол', 'nemosol'],
        ['Vermoks', 'Вермокс', 'vermox'],
        ['Pirantel', 'Пирантел', 'pyrantel'],
        ['Dekaris', 'Декарис', 'decaris'],
        ['Levomekol', 'Левомеколь', 'levomecol'],
        ['Bepanten', 'Бепантен', 'bepanthen'],
        ['Pantenol', 'Пантенол', 'panthenol'],
        ['Baneotsin', 'Банеоцин', 'baneocin'],
        ['Solkoseril', 'Солкосерил', 'solcoseryl'],
        ['Xlorgeksidin', 'Хлоргексидин', 'chlorhexidine'],
        ['Miramistin', 'Мирамистин', 'miramistin'],
        ['Furasilin', 'Фурацилин', 'furacilin'],
        ['Fenistil', 'Фенистил', 'fenistil'],
        ['Akriderm', 'Акридерм', 'acriderm'],
        ['Triderm', 'Тридерм', 'triderm'],
        ['Advantan', 'Адвантан', 'advantan'],
        ['Zoviraks', 'Зовиракс', 'zovirax'],
        ['Mikosist', 'Микосист', 'mycosyst'],
        ['Orungal', 'Орунгал', 'orungal'],
        ['Itrakonazol', 'Итраконазол', 'itraconazole'],
        ['Terjinan', 'Тержинан', 'tergynan'],
        ['Polijinaks', 'Полижинакс', 'polygynax'],
        ['Livarol', 'Ливарол', 'livarol'],
        ['Geksikon', 'Гексикон', 'hexicon'],
        ['Tsiston', 'Цистон', 'cystone'],
        ['Vitaprost', 'Витапрост', 'vitaprost'],
        ['Sildenafil', 'Силденафил', 'sildenafil'],
        ['Tadalafil', 'Тадалафил', 'tadalafil'],
        ['Gliklazid', 'Гликлазид', 'gliclazide'],
        ['Glimepirid', 'Глимепирид', 'glimepiride'],
        ['Forxiga', 'Форсига', 'forsiga'],
        ['Jardiance', 'Джардинс', 'jardins'],
        ['Yanuvia', 'Янувия', 'januvia'],
        ['Ozempik', 'Оземпик', 'ozempic'],
        ['Ferrum Lek', 'Феррум Лек', 'ferrum lek'],
        ['Maltofer', 'Мальтофер', 'maltofer'],
        ['Totema', 'Тотема', 'totema'],
        ['Tardiferon', 'Тардиферон', 'tardiferon'],
        ['Aktiferrin', 'Актиферрин', 'actiferrin'],
        ['Berlition', 'Берлитион', 'berlithion'],
        ['Tioqamma', 'Тиогамма', 'tiogamma'],
        ['Akvadetrim', 'Аквадетрим', 'aquadetrim'],
        ['Vigantol', 'Вигантол', 'vigantol'],
        ['Detrimaks', 'Детримакс', 'detrimax'],
        ['Kalsemin', 'Кальцемин', 'calcemin'],
        ['Magnelis B6', 'Магнелис B6', 'magnelis'],
        ['Magnerot', 'Магнерот', 'magnerot'],
        ['Neyrobion', 'Нейробион', 'neurobion'],
        ['Kombilipen', 'Комбилипен', 'combilipen'],
        ['Ataraks', 'Атаракс', 'atarax'],
        ['Fenibut', 'Фенибут', 'phenibut'],
        ['Donormil', 'Донормил', 'donormyl'],
        ['Melatonin', 'Мелатонин', 'melatonine'],
        ['Novo-Passit', 'Ново-Пассит', 'novo passit', 'novopassit'],
        ['Tenoten', 'Тенотен', 'tenoten'],
        ['Tsinnarizin', 'Циннаризин', 'cinnarizine'],
        ['Stugeron', 'Стугерон', 'stugeron'],
        ['Tanakan', 'Танакан', 'tanakan'],
        ['Bilobil', 'Билобил', 'bilobil'],
        ['Nootropil', 'Ноотропил', 'nootropil'],
        ['Pantogam', 'Пантогам', 'pantogam'],
        ['Korteksin', 'Кортексин', 'cortexin'],
        ['Serebrolizin', 'Церебролизин', 'cerebrolysin'],
        ['Semaks', 'Семакс', 'semax'],
        ['Vinpocetin', 'Винпоцетин', 'vinpocetine'],
        ['Trental', 'Трентал', 'trental'],
        ['Mexidol', 'Мексидол', 'mexidol'],
        ['Biotin', 'Биотин', 'biotin'],
        ['Kollagen', 'Коллаген', 'collagen'],
        ['Tsinkit', 'Цинкит', 'zincit'],
        ['Perfektil', 'Перфектил', 'perfectil'],
        ['Revalid', 'Ревалид', 'revalid'],
        ['Askorutin', 'Аскорутин', 'ascorutin'],
        ['Kalsiy D3 Nikomed', 'Кальций D3 Никомед', 'nikomed'],
        ['Metipred', 'Метипред', 'metypred'],
        ['Merkazolil', 'Мерказолил', 'mercazolil'],
        ['Montelukast', 'Монтелукаст'],
        ['Furosemid', 'Фуросемид'],
        ['Augmentin', 'Аугментин', 'agumentin', 'avgumentin', 'augmintin'],
        ['Azitromitsin', 'Азитромицин', 'azitromisin', 'azitramitsin', 'azithromycin', 'азитромисин'],
        ['Sumamed', 'Сумамед', 'sumamid', 'somamed'],
        ['Seftriakson', 'Цефтриаксон', 'tseftriakson', 'ceftriaxone', 'seftriyakson', 'seftryakson'],
        ['Siprolet', 'Ципролет', 'tsiprolet', 'ciprolet', 'sipralet'],
        ['Levofloksatsin', 'Левофлоксацин', 'levafloksatsin', 'levofloksasin', 'levofloxacin'],
        ['Metronidazol', 'Метронидазол', 'metranidazol', 'metronidozol'],
        ['Flukonazol', 'Флуконазол', 'flukanazol', 'flukanozol'],
        ['Biseptol', 'Бисептол', 'besiptol', 'beseptol', 'bisiptol'],
        ['Asiklovir', 'Ацикловир', 'atsiklovir', 'acyclovir', 'asiklaver'],
        ['Nolitsin', 'Нолицин', 'nolisin', 'nalitsin'],
        ['Furadonin', 'Фурадонин', 'furadanin', 'furodonin'],
        ['Furamag', 'Фурамаг', 'furamak'],
        ['Furagin', 'Фурагин', 'furagen'],
        ['Nitroksolin', 'Нитроксолин', 'nitroxoline'],
        ['Monural', 'Монурал', 'manural'],
        ['Urolesan', 'Уролесан', 'urolisan'],
        ['Fitolizin', 'Фитолизин', 'fitolezin'],
        ['Nistatin', 'Нистатин', 'nestatin'],
        ['Terbinafin', 'Тербинафин', 'terbenafin'],
        ['Lamisil', 'Ламизил', 'lamizil'],
        ['Klotrimazol', 'Клотримазол', 'clotrimazole'],
        ['Ketokonazol', 'Кетоконазол', 'ketoconazole'],
        ['Prostamol', 'Простамол', 'prastamol'],
        ['Omnik', 'Омник', 'omnic'],
        ['Tamsulozin', 'Тамсулозин', 'tamsulosin'],
        ['Komplivit', 'Компливит', 'complivit'],
        ['Sentrum', 'Центрум', 'centrum'],
        ['Duovit', 'Дуовит', 'duovet'],
        ['Aevit', 'Аевит', 'aivet'],
        ['Pikovit', 'Пиковит', 'pikovet'],
        ['Vitrum', 'Витрум', 'vetrum'],
        ['Rinzai', 'Ринза', 'rinza'],

        // Stomach, digestion, liver
        ['Omeprazol', 'Омепразол', 'omeprozol', 'omiprazol', 'omaprazol', 'omeprazole'],
        ['Omez', 'Омез', 'omes', 'omiz'],
        ['Nolpaza', 'Нольпаза', 'nolpoza', 'nalpaza'],
        ['Pantoprazol', 'Пантопразол', 'pantaprazol', 'pantoprozol'],
        ['Rabeprazol', 'Рабепразол', 'rabiprazol', 'rebeprazol'],
        ['De-Nol', 'Де-Нол', 'de nol', 'denol', 'динол'],
        ['Almagel', 'Алмагель', 'almagil', 'olmagel'],
        ['Renni', 'Ренни', 'reni', 'renne'],
        ['Gastal', 'Гастал', 'gostal', 'gastol'],
        ['Mezim', 'Мезим', 'mizim', 'mezem'],
        ['Festal', 'Фестал', 'fistal', 'festol'],
        ['Pankreatin', 'Панкреатин', 'pankriyatin', 'pankriatin', 'pancreatin'],
        ['Kreon', 'Креон', 'krion', 'kreom'],
        ['Smekta', 'Смекта', 'smikta', 'smyekta'],
        ['Regidron', 'Регидрон', 'regedron', 'rigitron'],
        ['Enterosgel', 'Энтеросгель', 'enterosgil', 'interosgel'],
        ['Loperamid', 'Лоперамид', 'loperomed', 'lapiramid'],
        ['Linex', 'Линекс', 'lineks', 'leneks'],
        ['Hilak Forte', 'Хилак Форте', 'hilak forte', 'xilak forte', 'hilak'],
        ['Espumizan', 'Эспумизан', 'ispumizan', 'espumezan'],
        ['Duspatalin', 'Дюспаталин', 'dyuspatalin', 'duspatalen'],
        ['Motilium', 'Мотилиум', 'matilium', 'motilyum'],
        ['Karsil', 'Карсил', 'karsel', 'korsil'],
        ['Essentiale', 'Эссенциале', 'essensiale', 'essentsiale', 'isensiale'],
        ['Alloxol', 'Аллохол', 'alloxol', 'allohol', 'alohol'],
        ['Xolosas', 'Холосас', 'xolosas', 'holosas', 'halosas'],
        ['Ursofalk', 'Урсофальк', 'ursafalk', 'ursofolik'],
        ['Heptral', 'Гептрал', 'geptral', 'giptral'],
        ['Dyufalak', 'Дюфалак', 'dufalak', 'dyufolak'],
        ['Kanefron', 'Канефрон', 'konefron', 'kanifron'],

        // Allergy
        ['Suprastin', 'Супрастин', 'suprasten', 'suprostin', 'siprastin'],
        ['Loratadin', 'Лоратадин', 'loratedin', 'laratadin', 'lorotadin'],
        ['Setirizin', 'Цетиризин', 'tsetirizin', 'cetirizine', 'setirezin'],
        ['Zirtek', 'Зиртек', 'zyrtec', 'zertek'],
        ['Tavegil', 'Тавегил', 'tavegel', 'tavigil'],
        ['Diazolin', 'Диазолин', 'deazolin', 'diazolen'],
        ['Kestin', 'Кестин', 'kisten', 'kestin'],
        ['Erius', 'Эриус', 'eryus', 'eriyus'],

        // Diabetes, thyroid, hormones
        ['Metformin', 'Метформин', 'metformen', 'mitformin', 'metfarmen'],
        ['Siofor', 'Сиофор', 'siafor', 'seofor'],
        ['Glukofaj', 'Глюкофаж', 'glyukofaj', 'glucophage', 'glukofazh'],
        ['Diabeton', 'Диабетон', 'deabeton', 'diabiton'],
        ['Amaryl', 'Амарил', 'amaril', 'amarel'],
        ['L-Tiroksin', 'L-Тироксин', 'l tiroksin', 'eltiroksin', 'tiroksin', 'тироксин'],
        ['Eutiroks', 'Эутирокс', 'evtiroks', 'euteroks'],
        ['Yodomarin', 'Йодомарин', 'yodamarin', 'iodomarin', 'ёдомарин'],
        ['Dufaston', 'Дюфастон', 'dyufaston', 'dufoston'],
        ['Utrozhestan', 'Утрожестан', 'utrojestan', 'utrajestan'],

        // Vitamins, minerals, brain & nerves
        ['Vitamin D3', 'Витамин D3', 'vitamin d3', 'vitamin d 3', 'vitamind3', 'витамин д3', 'витамин д 3'],
        ['Vitamin D', 'Витамин D', 'vitamin d', 'витамин д'],
        ['Vitamin C', 'Витамин C', 'vitamin c', 'vitamin s', 'витамин с', 'витамин ц'],
        ['Vitamin B12', 'Витамин B12', 'vitamin b12', 'витамин в12'],
        ['Vitamin B6', 'Витамин B6', 'vitamin b6', 'витамин в6'],
        ['Magniy B6', 'Магний B6', 'magniy b6', 'magne b6', 'magni b6', 'magniy', 'magnesium', 'магний в6', 'магний б6', 'магне в6'],
        ['Kalsiy D3', 'Кальций D3', 'kalsiy d3', 'kalsi d3', 'kaltsiy d3', 'calcium d3', 'kalsiy', 'кальций д3'],
        ['Omega 3', 'Омега 3', 'omega 3', 'omega3', 'omego 3', 'омега 3'],
        ['Foliy kislota', 'Фолиевая кислота', 'foliy kislota', 'foliyevaya kislota', 'folic acid', 'foliy'],
        ['Sorbifer', 'Сорбифер', 'sorbifor', 'sarbifer'],
        ['Elevit', 'Элевит', 'elivit', 'elevet'],
        ['Supradin', 'Супрадин', 'supraden', 'suproden'],
        ['Neyromultivit', 'Нейромультивит', 'neyromultevit', 'neromultivit'],
        ['Milgamma', 'Мильгамма', 'milgama', 'melgamma'],
        ['Mildronat', 'Милдронат', 'meldronat', 'meldranat'],
        ['Meksidol', 'Мексидол', 'miksidol', 'meksedol'],
        ['Aktovegin', 'Актовегин', 'aktavigin', 'aktovigin'],
        ['Kavinton', 'Кавинтон', 'kaventоn', 'kaventon'],
        ['Piratsetam', 'Пирацетам', 'pirasetam', 'pirasitam', 'piracetam'],
        ['Glitsin', 'Глицин', 'glisin', 'glitsen', 'glycine'],
        ['Betaserk', 'Бетасерк', 'bitaserk', 'betasirk'],
        ['Afobazol', 'Афобазол', 'afabazol', 'afobozol'],
        ['Persen', 'Персен', 'persin', 'pirsen'],
        ['Valeryanka', 'Валерьянка', 'valerianka', 'valeryan'],
        ['Riboksin', 'Рибоксин', 'reboksin', 'ribaksin'],
    ];

    /** @var array<string, array{uz: string, ru: string}>|null */
    private static ?array $exactMap = null;

    /** @var array<int, array{uz: string, ru: string, skel: string, raw_lat: string}>|null */
    private static ?array $index = null;

    /**
     * Checks raw transcript first for multi-word STT mishearings (e.g. "paratsiya tomon" -> "Paratsetamol").
     */
    public static function replaceKnownMishearingsInText(string $text): string
    {
        self::boot();
        $multiWordAliases = [
            '/\bparatsiya\s+tomon\b/ui' => 'Paratsetamol',
            '/\bkardio\s+magnil\b/ui' => 'Kardiomagnil',
            '/\bкардио\s+магнил\b/ui' => 'Кардиомагнил',
            '/\bno\s+shpa\b/ui' => 'No-Shpa',
            '/\bно\s+шпа\b/ui' => 'Но-Шпа',
            '/\btrombo\s+ass?\b/ui' => 'Trombo ASS',
            '/\bтромбо\s+асс?\b/ui' => 'Тромбо АСС',
            '/\btaylol\s+[hx]ot\b/ui' => 'Taylol Hot',
            '/\bmagniy?\s+b\s*6\b/ui' => 'Magniy B6',
            '/\bkalsi[yi]?\s+d\s*3\b/ui' => 'Kalsiy D3',
            '/\bvitamin\s+d\s*3\b/ui' => 'Vitamin D3',
            '/\bvitamin\s+b\s*12\b/ui' => 'Vitamin B12',
            '/\bvitamin\s+b\s*6\b/ui' => 'Vitamin B6',
            '/\bomega\s*3\b/ui' => 'Omega 3',
        ];
        foreach ($multiWordAliases as $pattern => $replacement) {
            $text = preg_replace($pattern, $replacement, $text) ?? $text;
        }
        return $text;
    }

    /**
     * Returns canonical medicine name + original input if auto-corrected.
     *
     * @return array{title: string, corrected_from: ?string}
     */
    public static function correctTitle(string $rawTitle): array
    {
        self::boot();
        $trimmed = trim($rawTitle);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') < 3) {
            return ['title' => $trimmed, 'corrected_from' => null];
        }

        $isCyrillic = (bool) preg_match('/\p{Cyrillic}/u', $trimmed);
        $key = self::normalizeKey($trimmed);

        // 1) Exact match on canonical name or known alias
        if (isset(self::$exactMap[$key])) {
            $entry = self::$exactMap[$key];
            $canonical = $isCyrillic ? $entry['ru'] : $entry['uz'];
            $changed = mb_strtolower($canonical, 'UTF-8') !== mb_strtolower($trimmed, 'UTF-8');
            return [
                'title' => $canonical,
                'corrected_from' => $changed ? $trimmed : null,
            ];
        }

        // 2) Short tokens (<= 4 chars) should never be fuzzy-guessed into another medicine
        $len = mb_strlen($key, 'UTF-8');
        if ($len <= 4) {
            return ['title' => $trimmed, 'corrected_from' => null];
        }

        $inputSkel = self::phoneticSkeleton($trimmed);
        $inputSkelLen = strlen($inputSkel);
        if ($inputSkelLen < 4) {
            return ['title' => $trimmed, 'corrected_from' => null];
        }

        $bestEntry = null;
        $bestScore = 0.0;
        $bestDist = 99;
        $inputRawLat = self::translitKey($trimmed);
        $inputPrefix = substr($inputSkel, 0, 2);

        foreach (self::$index ?? [] as $item) {
            $candSkel = $item['skel'];
            $candLen = strlen($candSkel);
            if (abs($candLen - $inputSkelLen) > 2) {
                continue;
            }

            // Safety guard 1: first 2 phonetic chars MUST match (prevents Sefazolin->Diazolin, Metoprolol->Bisoprolol, Digoksin->Riboksin!)
            if (substr($candSkel, 0, 2) !== $inputPrefix) {
                continue;
            }

            $dist = levenshtein($inputSkel, $candSkel);
            $maxLen = max($inputSkelLen, $candLen);
            $skelRatio = 1.0 - ($dist / max(1, $maxLen));

            // Strict threshold: max 1 edit for <9 chars, max 2 edits for >=9 chars
            $allowedDist = $maxLen >= 9 ? 2 : 1;
            if ($dist > $allowedDist) {
                continue;
            }

            // Safety guard 2: raw transliterated similarity must also be strong (>= 0.78)
            $rawDist = levenshtein($inputRawLat, $item['raw_lat']);
            $rawRatio = 1.0 - ($rawDist / max(1, max(strlen($inputRawLat), strlen($item['raw_lat']))));
            if ($rawRatio < 0.78 || $skelRatio < 0.80) {
                continue;
            }

            $score = ($skelRatio + $rawRatio) / 2.0;
            if ($score > $bestScore || ($score === $bestScore && $dist < $bestDist)) {
                $bestScore = $score;
                $bestDist = $dist;
                $bestEntry = $item;
            }
        }

        if ($bestEntry !== null && $bestScore >= 0.80) {
            $canonical = $isCyrillic ? $bestEntry['ru'] : $bestEntry['uz'];
            $changed = mb_strtolower($canonical, 'UTF-8') !== mb_strtolower($trimmed, 'UTF-8');
            return [
                'title' => $canonical,
                'corrected_from' => $changed ? $trimmed : null,
            ];
        }

        return ['title' => $trimmed, 'corrected_from' => null];
    }

    /**
     * Checks whether a text string contains a known canonical medicine or exact alias.
     */
    public static function hasKnownMedicine(string $text): bool
    {
        self::boot();
        $key = self::normalizeKey($text);
        if ($key === '') {
            return false;
        }
        $tokens = preg_split('/[\s,.;:!?()]+/u', $key) ?: [];
        foreach ($tokens as $tok) {
            if (mb_strlen($tok, 'UTF-8') >= 3 && isset(self::$exactMap[$tok])) {
                return true;
            }
        }
        // Check 2-word aliases
        for ($i = 0; $i < count($tokens) - 1; $i++) {
            $pair = $tokens[$i] . ' ' . $tokens[$i + 1];
            if (isset(self::$exactMap[$pair])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Finds the first exact known pharmacy medicine inside a free-form sentence (UZ Latin or RU Cyrillic).
     * Prefers 2-word names (e.g. "Vitamin D3", "Trombo ASS") over single-word matches.
     */
    public static function findInText(string $text, string $preferLang = ''): ?string
    {
        self::boot();
        $trimmed = trim($text);
        if ($trimmed === '') {
            return null;
        }
        $useCyrillic = match ($preferLang) {
            'ru' => true,
            'uz', 'en' => false,
            default => (bool) preg_match('/\p{Cyrillic}/u', $trimmed),
        };
        $norm = self::normalizeKey($trimmed);
        if ($norm === '') {
            return null;
        }
        $tokens = array_values(array_filter(explode(' ', $norm), static fn (string $t): bool => $t !== ''));

        // Prefer 3-word and 2-word exact matches first (e.g. "politsiya tomon", "vitamin d3", "no shpa", "trombo ass")
        for ($i = 0; $i < count($tokens) - 2; $i++) {
            $tri = $tokens[$i] . ' ' . $tokens[$i + 1] . ' ' . $tokens[$i + 2];
            if (isset(self::$exactMap[$tri])) {
                return $useCyrillic ? self::$exactMap[$tri]['ru'] : self::$exactMap[$tri]['uz'];
            }
        }
        for ($i = 0; $i < count($tokens) - 1; $i++) {
            $pair = $tokens[$i] . ' ' . $tokens[$i + 1];
            if (isset(self::$exactMap[$pair])) {
                return $useCyrillic ? self::$exactMap[$pair]['ru'] : self::$exactMap[$pair]['uz'];
            }
        }
        foreach ($tokens as $tok) {
            if (mb_strlen($tok, 'UTF-8') < 3) {
                continue;
            }
            if (isset(self::$exactMap[$tok])) {
                return $useCyrillic ? self::$exactMap[$tok]['ru'] : self::$exactMap[$tok]['uz'];
            }
        }
        return null;
    }

    /**
     * Returns up to $limit close pharmacy-drug suggestions ("Did you mean?") for an unrecognized or typoed word.
     *
     * @return array<int, string>
     */
    public static function suggest(string $rawTitle, int $limit = 3, bool $allowRemote = false): array
    {
        self::boot();
        $trimmed = trim($rawTitle);
        if ($trimmed === '' || mb_strlen($trimmed, 'UTF-8') < 3) {
            return [];
        }

        $isCyrillic = (bool) preg_match('/\p{Cyrillic}/u', $trimmed);
        $key = self::normalizeKey($trimmed);
        if (isset(self::$exactMap[$key])) {
            return [];
        }

        $inputSkel = self::phoneticSkeleton($trimmed);
        $inputRaw = self::translitKey($trimmed);
        $inputLen = strlen($inputSkel);
        if ($inputLen < 3) {
            return [];
        }

        $scored = [];
        $seen = [];
        foreach (self::$index ?? [] as $item) {
            $canonical = $isCyrillic ? $item['ru'] : $item['uz'];
            if (isset($seen[$canonical])) {
                continue;
            }
            $seen[$canonical] = true;

            $candSkel = $item['skel'];
            $candRaw = $item['raw_lat'];

            // Strong boost for shared prefix (e.g. "kardio" -> Kardiomagnil, Kardioask, Kardiket)
            $prefixMatch = str_starts_with($candRaw, $inputRaw) || str_starts_with($candSkel, $inputSkel);
            if ($prefixMatch) {
                $scored[] = ['name' => $canonical, 'score' => 0.92 - (max(0, strlen($candSkel) - $inputLen) * 0.01)];
                continue;
            }

            // First phonetic letter must match to avoid nonsensical suggestions
            if ($candSkel[0] !== $inputSkel[0]) {
                continue;
            }
            if (abs(strlen($candSkel) - $inputLen) > 4) {
                continue;
            }

            $dist = levenshtein($inputSkel, $candSkel);
            $maxLen = max($inputLen, strlen($candSkel));
            $ratio = 1.0 - ($dist / max(1, $maxLen));
            if ($ratio >= 0.56) {
                $scored[] = ['name' => $canonical, 'score' => $ratio];
            }
        }

        usort($scored, static fn (array $a, array $b): int => $b['score'] <=> $a['score']);
        $local = array_column(array_slice($scored, 0, max(1, $limit)), 'name');

        // Tier 2 (disabled during live bot hot-path so replies never stall on external HTTP)
        if ($allowRemote && count($local) < $limit && strlen($inputRaw) >= 5 && !$isCyrillic) {
            foreach (self::rxNormSpellingSuggestions($trimmed, $limit) as $remote) {
                if (!in_array($remote, $local, true)) {
                    $local[] = $remote;
                }
                if (count($local) >= $limit) {
                    break;
                }
            }
        }

        return array_slice($local, 0, max(1, $limit));
    }

    /** @var array<string, array<int, string>>|null */
    private static ?array $rxCache = null;

    /**
     * Queries the free NIH RxNorm spellingSuggestions API (covers tens of thousands of global drugs)
     * with a strict 1s timeout and in-memory + JSON cache so it never slows down the bot.
     *
     * @return array<int, string>
     */
    private static function rxNormSpellingSuggestions(string $term, int $limit = 3): array
    {
        $key = self::normalizeKey($term);
        $cacheFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'rx_cache.json';
        if (self::$rxCache === null) {
            self::$rxCache = [];
            if (is_file($cacheFile)) {
                $loaded = json_decode((string) file_get_contents($cacheFile), true);
                if (is_array($loaded)) {
                    self::$rxCache = $loaded;
                }
            }
        }
        if (array_key_exists($key, self::$rxCache) && is_array(self::$rxCache[$key])) {
            return array_slice(self::$rxCache[$key], 0, $limit);
        }

        $url = 'https://rxnav.nlm.nih.gov/REST/spellingsuggestions.json?name=' . rawurlencode($term);
        $ch = curl_init($url);
        if ($ch === false) {
            return [];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => 1,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_TCP_NODELAY => 1,
            CURLOPT_USERAGENT => 'DoriVaqtiBot/1.0',
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || $httpCode !== 200) {
            self::$rxCache[$key] = [];
            return [];
        }

        $decoded = json_decode((string) $raw, true);
        $list = $decoded['suggestionGroup']['suggestionList']['suggestion'] ?? [];
        if (!is_array($list)) {
            $list = [];
        }

        $firstChar = strtolower(substr(self::translitKey($term), 0, 1));
        $clean = [];
        $seen = [];
        foreach ($list as $item) {
            $name = trim((string) $item);
            if ($name === '' || preg_match('/[^a-zA-Z0-9\s\-]/', $name)) {
                continue;
            }
            if (strtolower(substr($name, 0, 1)) !== $firstChar) {
                continue;
            }
            $pretty = mb_convert_case($name, MB_CASE_TITLE, 'UTF-8');
            $low = strtolower($pretty);
            if (!isset($seen[$low]) && $low !== strtolower($term)) {
                $seen[$low] = true;
                $clean[] = $pretty;
            }
            if (count($clean) >= 5) {
                break;
            }
        }

        self::$rxCache[$key] = $clean;
        if (count(self::$rxCache) > 2000) {
            self::$rxCache = array_slice(self::$rxCache, -1500, null, true);
        }
        @file_put_contents($cacheFile, json_encode(self::$rxCache, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        return array_slice($clean, 0, $limit);
    }

    private static function boot(): void
    {
        if (self::$exactMap !== null && self::$index !== null) {
            return;
        }

        self::$exactMap = [];
        self::$index = [];

        foreach (self::ENTRIES as $entry) {
            $uz = $entry[0];
            $ru = $entry[1];
            $pair = ['uz' => $uz, 'ru' => $ru];

            foreach ($entry as $variant) {
                $k = self::normalizeKey($variant);
                self::$exactMap[$k] = $pair;
            }

            self::$index[] = [
                'uz' => $uz,
                'ru' => $ru,
                'skel' => self::phoneticSkeleton($uz),
                'raw_lat' => self::translitKey($uz),
            ];
        }
    }

    private static function translitKey(string $s): string
    {
        $s = self::normalizeKey($s);
        $cyrToLat = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
            'ж' => 'j', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
            'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'х' => 'h', 'ц' => 'ts', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sh', 'ъ' => '',
            'ы' => 'i', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'ғ' => 'g', 'қ' => 'k',
            'ҳ' => 'h', 'ў' => 'o',
        ];
        $s = strtr($s, $cyrToLat);
        return str_replace(["'", '-', ' '], '', $s);
    }

    private static function normalizeKey(string $s): string
    {
        $s = mb_strtolower(trim($s), 'UTF-8');
        $s = str_replace(['‘', '’', 'ʻ', 'ʼ', '`', 'ё'], ["'", "'", "'", "'", "'", 'yo'], $s);
        $s = preg_replace('/\s+/u', ' ', $s) ?? $s;
        return $s;
    }

    private static function phoneticSkeleton(string $s): string
    {
        $s = self::normalizeKey($s);
        $cyrToLat = [
            'а' => 'a', 'б' => 'b', 'в' => 'v', 'г' => 'g', 'д' => 'd', 'е' => 'e', 'ё' => 'yo',
            'ж' => 'j', 'з' => 'z', 'и' => 'i', 'й' => 'y', 'к' => 'k', 'л' => 'l', 'м' => 'm',
            'н' => 'n', 'о' => 'o', 'п' => 'p', 'р' => 'r', 'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'х' => 'h', 'ц' => 's', 'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sh', 'ъ' => '',
            'ы' => 'i', 'ь' => '', 'э' => 'e', 'ю' => 'yu', 'я' => 'ya', 'ғ' => 'g', 'қ' => 'k',
            'ҳ' => 'h', 'ў' => 'o',
        ];
        $s = strtr($s, $cyrToLat);
        $s = str_replace(['ts', 'ph', 'kh', 'x', 'q', 'c', "'", '-', ' '], ['s', 'f', 'h', 'h', 'k', 'k', '', '', ''], $s);
        // Normalize vowel swaps common in Uzbek/Russian speech
        $s = str_replace(['y', 'e'], ['i', 'i'], $s);
        // Collapse repeated consonants/vowels (e.g. "amoksitsillin" -> "amoksisilin")
        $s = preg_replace('/(.)\1+/u', '$1', $s) ?? $s;
        return $s;
    }
}
