# Kontrola administrácie podľa finálneho návrhu

Návrh: artefakt „Design“, stránka `final` (218 plôch `F-*`, `F-T-*` tablet 1024×768, `F-M-*` mobil 390×844).
Každá stránka sa porovnáva na PC (1440), tablete (1024) a mobile (390) a hotová je až vtedy, keď sedí 1:1.

## Postup pre každú stránku

1. Vykresliť návrh (PC, tablet, mobil, aj varianty `-uprava`, `-filtre`, detail) a snímky z aplikácie v rovnakej veľkosti.
2. Porovnať vedľa seba prvok po prvku podľa zoznamu nižšie.
3. Opraviť rozdiely, znova nasnímať a porovnať. Až potom ďalšia stránka.
4. Funkcie, ktoré v návrhu nie sú: ponechať v štýle návrhu (na mobile nesmú rušiť) a zapísať do zoznamu na konci.

## Kontrolný zoznam

**Hlavička stránky**
- Nadpis: veľkosť, hrúbka, riadkovanie; podnadpis (text, farba, poradie nad/pod nadpisom).
- Tlačidlá: poradie, farba (primárne/sekundárne), ikona, výška, zaoblenie, medzery; na mobile okrúhle ikony vpravo.
- Zarovnanie tlačidiel na spodok nadpisu (PC, tablet) alebo na stred (mobil).

**Obsah**
- Mriežka: počet stĺpcov, pomer šírok, medzery, ktoré karty sú vedľa seba a ktoré pod sebou.
- Karty: okraj (1px rámik), zaoblenie, vnútorné odsadenie, hlavička karty (nadpis, počet v zátvorke, odkaz vpravo).
- Riadky zoznamov: výška, odsadenie, oddeľovač, primárny text, podtext, štítok stavu, suma zarovnaná vpravo.
- Prázdne stavy, dlhé texty (orezanie trojbodkou), čísla bez zalomenia.

**Tabuľky a zoznamy**
- Lišta: vyhľadávanie, Filtre, triedenie, štítky (záložky) a ich počty.
- Stĺpce: poradie, zarovnanie, šírky; hromadný výber; stránkovanie.
- Mobil: riadok ako v návrhu (miniatúra/iniciály, dva riadky textu, vpravo suma alebo štítok, šípka), skupiny s farebnou bodkou.

**Okná, panely, filtre**
- Modálne okno a bočný panel sú nad hornou lištou aj nad spodnou navigáciou.
- Pri otvorenom okne sa pozadie neposúva (zamknutý scroll), klik mimo a Esc zatvoria.
- Na mobile okno ako spodný list s úchytom, tlačidlá na spodku, nič neprekrýva spodná lišta.
- Filtre: rozloženie polí, tlačidlá Použiť/Zrušiť, počet aktívnych filtrov.

**Navigácia**
- PC: bočný panel (aktívna položka, počty), horná lišta (drobčeky, hľadanie, zvonček, Obchod).
- Tablet: bočný pás s ikonami (Prehľad, Objednávky, Produkty, Správy, Zákazníci, Viac, Nastavenia).
- Mobil: plávajúca spodná lišta (Prehľad, Objednávky, Produkty, Správy, Viac), ponuka „Viac“.

**Vždy**
- Žiadny vodorovný posun stránky na mobile, obsah nie je skrytý pod spodnou lištou.
- Tmavý režim čitateľný, texty z prekladov (sk, cs, en).

## Funkcie navyše oproti návrhu (rozhodnúť naraz)

| Stránka | Funkcia | Ako je zobrazená |
|---|---|---|
| Nástenka | Spustenie obchodu (kontrolný zoznam) | Ponechané (rozhodnutie). Karta nad súhrnom, kým nie je hotová alebo skrytá. |
| Nástenka | Najpredávanejšie produkty | Ponechané (rozhodnutie). PC a tablet pod návrhom, na mobile skryté. |
| Nástenka | Prepínač 7 / 30 / 90 dní pri grafe | Ponechané (rozhodnutie). Pod grafom. |
| Nástenka | Karta Obchod: návštevy dnes a konverzia | Pridané počítadlo návštev obchodu (súčet za deň, bez osobných údajov). |
| Nástenka | Odkaz „Pripomienky“ pod zoznamom na vybavenie | Odstránený z nástenky (nie je v návrhu); nastavenie pripomienok je v Objednávkach cez ozubené koliesko. |
| Nástenka (mobil) | Spustenie obchodu | Na mobile pod zoznamom na vybavenie, aby neodsúval hlavné údaje. |
| Ponuka „Viac“ (mobil) | Všetky položky menu | Návrh ukazuje výber 12 dlaždíc; ponuka má všetky položky (inak by na mobile neboli dostupné). Štýl, poradie skupín a ikony podľa návrhu. |
| Bočný pás (tablet) | Zákazníci | Doplnené podľa návrhu. |
| Produkty | Možnosti radenia (Najstaršie, Názov A–Z, Najmenej na sklade) | Návrh ukazuje iba tlačidlo „Najnovšie“; ďalšie voľby sú v jeho ponuke. |
| Produkty | Hromadná akcia „Zobraziť“ | Biele tlačidlo v lište výberu vedľa „Skryť“. |
| Produkty | Odkazy „Vybrať všetko / Zrušiť výber“ v lište výberu | Skryté (nie sú v návrhu), výber cez zaškrtávacie pole v hlavičke. |
| Produkty (mobil) | Filtre | Skryté, návrh ich na mobile nemá; ostávajú čipy. |
| Produkty | Rýchla úprava v menu riadka | Odstránená z menu; ostáva kliknutím na cenu alebo sklad. |
| Produkty | Duplikovať produkt | Pridané do menu riadka (kópia je skrytá, bez kódu a so skladom 0). |
| Produkty (PC) | Voľba zoskupenia | Skrytá; zoskupenie podľa skladu iba na mobile podľa návrhu. |
| Štítky | „Zobraziť produkty“ v menu riadka | Otvorí Produkty s novým filtrom podľa štítku (filter pridaný medzi filtre produktov). |
| Štítky | Automatický preklad | Odkaz „Preložiť automaticky“ a doplnenie prázdnych prekladov po vyplnení názvu, iba ak je nastavený prekladač. |
| Štítky | Vlastná farba textu zo starších údajov | Zobrazí sa ako tretia voľba vedľa Biely / Čierny, kým ju nezmeníte. |
| Štítky (tablet) | Odkaz „Preložiť“ v upozornení | Nie je; preklad sa dopĺňa v riadkoch Preklady v paneli. |
| Štítky | Náhľad karty | Názov produktu je ukážkový text „Ukážkový produkt“ (návrh: konkrétny produkt). |
| Štítky (mobil) | Riadky Preklady v spodnom liste | Ponechané (návrh na mobile ukazuje iba upozornenie), inak by sa preklad na mobile nedal upraviť. |
| Stavy | „Zobraziť produkty“ v menu riadka | Otvorí Produkty s novým filtrom podľa stavu dostupnosti (filter pridaný medzi filtre produktov). |
| Stavy | Odkaz „Priradiť produkty“ v upozornení | Otvorí zoznam produktov (stav sa priraďuje v produkte). |
| Stavy (tablet, mobil) | Popis pod „Preklady“ | Bez prekladača „Prázdne = text v predvolenom jazyku“, s prekladačom „Preloží sa po uložení“ ako v návrhu. |
| Štítky, Stavy, Parametre | Odkaz „Preložiť“ v upozornení | Otvorí záznam v paneli (adresa `?edit=ID`). |
| Parametre | Riadok „Zobrazenie“ obsahuje doterajšie nastavenia | Miesto zobrazenia, zobraziť zákazníkom, skupina, nápoveda, najlepšia hodnota v porovnávači, hodnota v každom jazyku a „Pre“ (pri funkcii Vlastné polia pre ďalšie objekty). |
| Parametre | Riadok „Preklady“ | Pri úprave výber jazyka, v ktorom sa upravuje názov, nápoveda a možnosti; pri pridaní „Preklady doplníte po uložení“ (obchod nemá automatický preklad pri uložení). |
| Parametre (tablet) | Prepínač „Povinný“ | V F-T-Parametre chýba, ponechaný ako na PC a mobile (inak by sa na tablete nedal nastaviť). |
| Parametre (mobil) | Pole „Jednotka“ vedľa typu | V F-M-Parametre-uprava chýba, ponechané ako na PC (inak by sa na mobile nedala zmeniť). |
| Parametre | Poradie možností | Čipy sa nedajú presúvať; nová možnosť sa pridá na koniec. |
| Parametre | Typy mimo návrhu | Dlhý text, viacnásobný výber, dátum a odkaz majú vlastnú ikonu a farbu dlaždice v štýle návrhu. |
| Výrobcovia | Poradie výrobcov | Nový stĺpec `position` (migrácia); poradie sa mení potiahnutím a platí aj vo výbere výrobcu pri produkte. |
| Výrobcovia | Web bez „https://“ | Dá sa zadať „vyrobca.sk“ ako v návrhu; uloží sa s „https://“. |
| Výrobcovia | „Zobraziť produkty“ v menu riadka, „Doplniť adresu“ a „Priradiť produkty“ v upozornení | Filter produktov podľa výrobcu (nový), úprava v paneli, zoznam produktov. |
| Sklady | Poradie výdaja | V ponuke triedenia sú „Poradie výdaja“ a „Zmeniť poradie výdaja“ (presúvanie riadkov); návrh má iba „Najnovšie“. |
| Sklady | Text pri prepínači Aktívny | „Z vypnutého skladu sa v obchode nepredáva“ namiesto „Do vypnutého skladu sa nedá prijať tovar“, lebo tak to naozaj funguje. |
| Sklady | Riadok Preklady pri úprave | Názov skladu sa prekladá; pri pridávaní sa riadok nezobrazuje (ako v návrhu). |
| Sklady | „Odstrániť sklad“ | Ponúka sa iba pri sklade bez zásob, ak existuje ďalší sklad (inak by sa stratili šarže). |
| Sklady | „Zobraziť zásoby“ v menu riadka | Otvorí Zásoby a šarže filtrované na sklad. |
| Typy produktov | Vlastné polia typu | Zbalený riadok v paneli (v návrhu nie je); pole Poradie nahradilo potiahnutie riadku. |
| Typy produktov | Preklady pri pridávaní | Ak obchod nemá automatický preklad, riadok ukazuje jazyky namiesto „Preloží sa po uložení“. |
| Typy produktov | Filter produktov podľa typu | Nový filter v Produktoch pre „Zobraziť produkty“ v menu riadka. |
| Kategórie | Zbalenie stromu | Stav zbalených rodičov si pamätá prehliadač; predvolene je všetko rozbalené („Zbaliť všetko“). |
| Kategórie | Filtre | Filter „Nadradená kategória“ (návrh ukazuje iba tlačidlo Filtre). |
| Kategórie | Počet produktov rodiča | Ukazuje produkty priradené priamo kategórii (návrh sčituje podkategórie). |
| Kategórie | Stránkovanie | Strom je bez stránkovania, aby sa podkategórie nerozdelili. |
| Všetky zoznamy | Počty v kartách | Počet je obyčajný text 6 px za názvom ako v návrhu (predtým odznak s okrajmi). |
| Hodnotenia | Riadok bez „…“ | Schváliť/Zamietnuť sú v paneli a v lište výberu; odstránenie je v úplnej úprave (ceruzka v paneli). |
| Hodnotenia | Triedenie | Okrem „Najnovšie“ aj Najstaršie, Najlepšie a Najhoršie hodnotené. |
| Hodnotenia | Filtre | Stav, Overený nákup, Počet hviezdičiek. |
| Hodnotenia | Mobil – predvolená záložka | Návrh ukazuje aktívnu „Čakajú“; predvolene je „Všetky“ (rovnako ako na PC), „Všetky“ je na mobile posledná. |
| Doplnky | Popis na tablete a mobile | Pole Popis je na všetkých šírkach (návrh ho má iba na PC); zobrazuje sa v obchode. |
| Doplnky | Náhľad v košíku | Náhľad pri úprave je na všetkých šírkach (návrh ho ukazuje na mobile). |
| Doplnky | Ponuka riadku | Upraviť, Zobraziť produkty (filter Doplnky v zozname produktov), Odstrániť. |
| Všetky formuláre | Ceny | Desatinná čiarka v poliach ceny podľa jazyka („2,00“). |
| Zásoby a šarže | Filtre | Filter Sklad (pri viacerých skladoch); na mobile ikona pred štítkami ako v návrhu. |
| Zásoby a šarže | Triedenie | Okrem „Najnovšie“ aj Najskôr expiruje a Najstaršie. |
| Zásoby a šarže | Príjem tovaru – Poznámka | Pole Poznámka (zapíše sa do histórie skladu); návrh ho nemá. |
| Zásoby a šarže | Ponuka riadku | Detail šarže, Inventúra, Údaje šarže (oprava čísla a dátumov), Presunúť, Odpísať. |
| Zásoby a šarže | Detail šarže na PC a tablete | Klik na riadok otvorí detail z F-M-Zasoby-uprava aj na PC (prekryje panel príjmu) a na tablete (panel vpravo). |
| Zásoby a šarže | Hromadný odpis | Odstránený (návrh nemá výber riadkov); odpis je v ponuke riadku a v detaile šarže. |
| Kategória (detail) | Poradie | Pole Poradie v Základných (dá sa meniť aj ťahaním v zozname); návrh ho nemá. |
| Kategória (detail) | Obrázok | Nahratie súboru a „Z knižnice“ namiesto náhľadu so Zmeniť/Odstrániť (po nahratí sa zobrazí náhľad s odstránením). |
| Kategória (detail) | Preklady | Obsah záložky: jazyky so stavom a tlačidlom Upraviť; prepínač jazyka v hlavičke sa ukáže len počas úpravy iného jazyka. |
| Produkt (detail) | Inventúra | Ručná zmena skladu je tlačidlo pri poli „Počet kusov“ (záložka Sklad); návrh nemá ponuku „…“ v hlavičke. |
| Produkt (detail) | Obrázky | Nahratie súboru a „Z knižnice“; po nahratí mriežka náhľadov s posúvaním (návrh: dlaždice s „Pridať“). |
| Produkt (detail) | Krátky popis | Obyčajný text s počítadlom do 300 znakov; staršie formátovanie (HTML) sa pri úprave odstráni. |
| Produkt (detail) | Mobil – Zobraziť v obchode | Riadok v skupine „Na webe“ len pri viditeľnom produkte. |
| Produkt (detail) | Mobil – otvorená sekcia | „Hotovo“ vráti na prehľad sekcií, ukladá sa tlačidlom „Uložiť zmeny“ v prehľade. |
| Objednávky | Výber stĺpcov a zoskupenie | Ikony v lište tabuľky na PC a tablete (sivé); na mobile skryté. |
| Objednávky | Triedenie | Okrem „Najnovšie“ aj Najstaršie a Najvyššia suma. |
| Objednávka (detail) | Tlačidlá v hlavičke | Okrem hlavného kroku aj Tlačiť, Označiť ako zaplatenú, Zásielka a štítky; na tablete len ikony, na mobile v zozname „Ďalšie akcie“. |
| Objednávka (detail) | Ďalšie akcie (mobil) | Zmeniť stav, Tlačiť, Zaplatená, Zásielka, Pridať poznámku, Stránka pre zákazníka, Nezaplatená – riadky pod kartami. |
| Objednávka (detail) | Doklady a vrátenia | Záložky s dokladmi a reklamáciami pod kartami (nie sú v návrhu). |
| Kupóny | Interný popis | Na tablete a mobile ostáva v paneli (návrh ho tam neukazuje), aby sa dal upraviť. |
| Kupóny | Triedenie | Okrem „Najnovšie“ aj Najstaršie. |
| Kupóny | Použitý N-krát · Objednávky (úprava) | Hotové – v paneli kupónu nad lístkom; odkaz otvorí objednávky s filtrom Kupón. |
| Skupiny zákazníkov | Stĺpec Ceny (s DPH / bez DPH) | Na PC ako v návrhu, na tablete skrytý. |
| Zákazníci | Výber stĺpcov | Ikona v lište na PC (na tablete a mobile skrytá). |
| Zákazníci | Triedenie | Najnovší, Najstarší, Najviac minuli, Podľa mena. |
| Zákazníci | Menu Nastavenia | Skupiny zákazníkov a Export (len so zapnutým modulom prenosu); „Vlastné polia“ z návrhu sú v nastaveniach katalógu. |
| Skupiny zákazníkov | Položka menu | Skrytá v bočnom menu, otvárajú sa z menu Nastavenia v zozname zákazníkov. |
| Zákazník (detail) | Ďalšie akcie (mobil) | Poslať odkaz na heslo a Odstrániť ostávajú v hlavičke aj na mobile. |
| Zákazník (detail) | Firma a IČO | Vlastné polia zákazníka sa zobrazia iba, ak sú nastavené. |
| Darčekové poukážky | Nastavenia | Tlačidlo v hlavičke (na mobile ikona) – návrh ho nemá. |
| Darčekové poukážky | Triedenie | Najnovšie, Najstaršie, Najvyšší zostatok, Najskôr expirujúce. |
| Darčekové poukážky | Interná poznámka (detail) | Ostáva v detaile poukážky, aby sa dala upraviť. |
| Darčekové poukážky | „Poukážka ešte nebola odoslaná“ | Hotové – pod e-mailom „Odoslaná dátum“ alebo „Poukážka ešte nebola odoslaná“ a odkaz Poslať / Poslať znova (nový stĺpec sent_at). |
| Darčekové poukážky | Odstrániť poukážku (detail) | Hotové – „Odstrániť poukážku“ pod uložením, iba kým nebola použitá (použitú treba vypnúť). |
| Doklady | Filtre | Filter „Tento mesiac“ ostáva (na PC a tablete tlačidlo, na mobile ikona). |
| Doklady | Nastavenia | Odkaz na nastavenia dokladov namiesto rozbaľovacieho menu. |
| Vrátenia | Filtre | Stav a typ žiadosti. |
| Vrátenia | Menu Nastavenia | Obsahuje Export CSV (obchod nemá samostatné nastavenia vrátení). |
| Vrátenie (detail) | Riešenie priamo v karte | Hotové – výber riešenia a odpoveď v karte; „Uznať reklamáciu“ a „Zamietnuť“ otvoria okno s predvyplnenými hodnotami (suma a upozornenie zákazníka). |
| Vrátenie (detail) | Priebeh s poznámkami | Hotové – pole „Napíšte internú poznámku“ a Pridať; riadky prijatie, poznámky (s autorom) a vybavenie. Doterajšia poznámka sa presunula do priebehu. |
| Vrátenie (detail) | Fotky od zákazníka | Hotové – formulár reklamácie prijme až 5 fotiek (súkromný disk), v detaile náhľady pod popisom. |
| Vrátenie (detail) | Ďalšie akcie | Začať riešiť, Zmeniť stav, Protokol, Dobropis; na mobile aj Zamietnuť. |
| Stránky | Zoskupenie na mobile | Nadpisy „V päte“ a „Ostatné“ nad prvou stránkou skupiny; skupiny sú v jednej karte, nie v samostatných. |
| Stránky, Články | Prepínač jazyka | Tlačidlo jazyka v hlavičke detailu (návrh ho nemá na všetkých šírkach). |
| Články | Nastavenia | Tlačidlo nastavení blogu v hlavičke (na tablete a mobile skryté). |
| Články | Filter kategórie v lište | Hotové – „Kategória ⌄“ vedľa Filtrov (ten istý filter ako v paneli Filtre). |
| Článok (detail) | História verzií | Odkaz v hlavičke (na tablete iba ikona). |
| Kategórie blogu | Preklady názvu priamo v paneli | Hotové – riadky „Preklady názvu“ s „Preložiť automaticky“ (pri nastavenom Prekladači); preklady popisu v zbalenom riadku. |
| Kategórie blogu | Počet článkov v paneli | Hotové – „N článkov · Zobraziť články“ (otvorí Články filtrované na kategóriu). |
| Komentáre | Filter článku v lište | Hotové – „Článok ⌄“ vedľa Filtrov (články s komentármi). |
| Komentáre | „Schváliť všetky“ (mobil) | Hotové – tlačidlo v hlavičke na telefóne (s potvrdením); na PC a tablete výber riadkov. |
| Ponuky | Nápoveda „Poradie a vnorenie zmeníte potiahnutím“ | Namiesto nej tlačidlo zoradenia v lište tabuľky; Náhľad v obchode je v hlavičke (na mobile skrytý). |
| Ponuky | Riadok „Pridať položku“ (mobil) | Pridáva sa tlačidlom + v hlavičke. |
| Uložené sekcie | Prepínač jazyka a Ďalšie akcie (mobil) | Ostávajú v hlavičke; Uložiť zmeny pláva dole. |
| Súbory | Dlaždica „Nahrajte súbory“ a „Zmazať nepoužívané“ | Hotové – dlaždica na začiatku mriežky otvorí nahrávanie; „Zmazať nepoužívané“ v lište zmaže všetky nepoužité (na mobile skryté). |
| Súbory | Triedenie | Hotové – Najnovšie, Najstaršie, Názov, Najväčšie. |
| Formuláre | Rada „Ako formulár zobraziť v obchode“ | Na PC pod zoznamom; na tablete a mobile skrytá. |
| Formulár (detail) | Záložky Polia / Nastavenia / Náhľad (mobil) | Hotové – prepínač záložiek nad sekciami na telefóne. |
| Odoslané formuláre | Filter formulára v lište | Hotové – „Všetky formuláre ⌄“ v lište namiesto Filtrov; „Označiť všetky ako prečítané“ je v hlavičke. |
| Newsletter | Odoslať všetkých do služby | Tlačidlo sa ukáže až po prepojení služby. |
| Presmerovania | Triedenie | Najpoužívanejšie, Najnovšie, Najstaršie. |
| Šablóny | Demo obsah, „Skontrolovať“ a ďalšie akcie | Na tablete a mobile ikona alebo v ponuke „…“; aktivácia na mobile v ponuke. |
| Účtovné exporty | História „Naposledy stiahnuté“ | Hotové – posledných 5 exportov, kliknutím sa stiahnu znova (pamätá si 10). |
| Evidencia obalov | Riadok „Ostatné“ a formulár obalov zásielok | Riadok Ostatné je navyše (materiál mimo kategórií návrhu); formulár obalov ostáva aj na mobile. |
| Export dát | Ikony na dlaždiciach „Čo exportovať“ | Hotové. |
| Export dát | Formáty JSON a XML, oddeľovač, kódovanie, výber stĺpcov | Ponechané navyše; ZIP faktúr je na mobile skrytý. |
| Import dát | Priebeh importu s percentami na mobile | Kroky sprievodcu zostávajú ako na PC. |
| Hromadný preklad | Odhad na mobile ako jeden riadok s pruhom | Hotové – „Odhad · N znakov“ s pásom čerpania limitu; Priebeh sa na mobile ukáže iba počas prekladu. |
| Moduly | Ponuka „…“ (zapnúť/vypnúť v núdzovom režime) | Na mobile ostáva v riadku namiesto šípky. |
| Zálohy | Súhrn (posledná, kontrola, externé úložisko) a karta Nastavenia záloh | Na mobile ponechané pod sebou; akcie zálohy cez „…“. |
| Aktualizácie | Nastavenia aktualizácií (e-mail, automatická inštalácia) | Ponechané navyše v bočnom stĺpci. |
| Stav systému | Nastavenie cronu (príkaz a webový cron) | Ponechané navyše pod kontrolami. |
| Logy | Stiahnuť log, filter úrovne, vyhľadávanie | Na mobile sa sťahovanie skryje; vymazanie je ikona. |
| Používatelia | Rola a posledné prihlásenie na tablete | Na tablete skryté (vidno ich v úprave), na mobile v riadku. |
| Môj profil | Posledné prihlásenie, účet od a odhlásenie | Na mobile ostáva odhlásenie, údaje sa skryjú. |
| Menu administrácie | Zobraziť všetko | Na mobile ikona v hlavičke. |
| Rezervácie | Aktívny filter „Iba nadchádzajúce“ | Ponechaný ako lišta filtrov; zoznam je zoradený od najbližšej rezervácie. |
| Kalendár (mobil) | Riadok „Voľný termín · Pridať“ medzi rezerváciami | Hotové – najbližší voľný termín po poslednej rezervácii dňa; Pridať otvorí rezerváciu s predvyplnenou službou, dňom a časom. |
| Kalendár (mobil) | Zobrazenie Deň / Týždeň / Mesiac | Na mobile denný prehľad s pásom týždňa; mriežka ostáva na tablete a PC. |
| Služby, zdroje (mobil) | Krátke nadpisy „Služby“ a „Zamestnanci“ | Hotové. |
| Voľno | Mesačný kalendár pod zoznamom | Ponechaný navyše aj na mobile. |
| Nastavenia (tablet) | Záložky namiesto podmenu | Podmenu je na tablete výber nad formulárom (ako na mobile). |
| Nastavenia | Funkcie obchodu v hlavičke rozcestníka | Na mobile ikona. |
| DPH, Sadzby DPH | Jedna stránka „Dane“ v návrhu | Ponechané dve stránky (nastavenia DPH a zoznam sadzieb), obe s podmenu nastavení. |
| Dopravcovia | Prehľad dopravcov | Bez samostatného prehľadu – každý dopravca je priamo v podmenu (Prepojenia). |
| Dopravcovia (detail) | Hlavičková karta dopravcu | Stránky dopravcov ostávajú ako formulár so sekciami (prihlasovacie údaje, zásielky), bez karty. |
| Nastavenia (mobil) | Podmenu ako zoznam | Na mobile výber nad nadpisom, rovnako ako na tablete. |
| Platby, Vlastné výdajné miesta | Pridanie v okne | Pridanie a úprava v bočnom paneli vpravo ako v ostatných zoznamoch. |
| Súkromie | Lehoty uchovávania | Riadky: popis vľavo, dni a prepínač vpravo; na mobile pod sebou. |
