-- KnowledgeFeed Database Schema
-- MySQL 8.0+

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS knowledgefeed CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE knowledgefeed;

-- Categories
CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE,
    slug VARCHAR(50) NOT NULL UNIQUE,
    color VARCHAR(7) DEFAULT '#6366f1'
) ENGINE=InnoDB;

INSERT INTO categories (name, slug, color) VALUES
('Technologia', 'technologia', '#6366f1'),
('Produktywność', 'produktywnosc', '#10b981'),
('Biznes', 'biznes', '#f59e0b'),
('Nauka', 'nauka', '#3b82f6'),
('Rozwój osobisty', 'rozwoj', '#ec4899');

-- Users
CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT DEFAULT NULL,
    is_ai TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_username (username),
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- Posts
CREATE TABLE IF NOT EXISTS posts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    category_id INT UNSIGNED NOT NULL,
    likes_count INT UNSIGNED DEFAULT 0,
    views_count INT UNSIGNED DEFAULT 0,
    ai_generated TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_category_id (category_id),
    INDEX idx_created_at (created_at),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

-- Follows
CREATE TABLE IF NOT EXISTS follows (
    follower_id INT UNSIGNED NOT NULL,
    following_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (follower_id, following_id),
    INDEX idx_following (following_id),
    FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Likes
CREATE TABLE IF NOT EXISTS likes (
    user_id INT UNSIGNED NOT NULL,
    post_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, post_id),
    INDEX idx_post_id (post_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;

-- Sample users (passwords: TestUser123 for all)
INSERT INTO users (username, email, password_hash, bio, is_ai) VALUES
('ai_bot', 'ai@knowledgefeed.pl', '$2y$12$dummy_hash_ai_bot_placeholder__', 'Asystent AI generujący treści edukacyjne 🤖', 1),
('anna_kowalska', 'anna@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Programistka z 5-letnim doświadczeniem. Pasjonuje mnie Python i machine learning.'),
('marek_nowak', 'marek@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Przedsiębiorca i mentor startupów. Pomagam budować biznesy od zera.'),
('julia_wisniewska', 'julia@example.com', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Psycholog i coach produktywności. Piszę o efektywności i zdrowiu psychicznym.');

-- Note: The hash above is for password "secret" - update with proper hash in production
-- For testing use: anna@example.com / TestUser123

-- Update passwords properly
UPDATE users SET password_hash = '$2y$12$LcmGBi8/HiXI5xhyxUXHROA1qFtFx1B0jJx3V8Gh5VC.sUO4RG1Oy' WHERE username != 'ai_bot';
-- Password for test accounts: TestUser123

-- Sample AI-generated posts
INSERT INTO posts (user_id, title, content, category_id, likes_count, views_count, ai_generated, created_at) VALUES
(1, 'Przyszłość sztucznej inteligencji w edukacji', 
'## Rewolucja edukacyjna dzięki AI\n\nSztuczna inteligencja zmienia oblicze edukacji w sposób, którego jeszcze kilka lat temu nikt nie przewidywał. Od spersonalizowanych planów nauczania po inteligentnych asystentów edukacyjnych – AI staje się nieodłącznym elementem nowoczesnego kształcenia.\n\n### Personalizacja na nieznaną dotąd skalę\n\nTraditional education follows a one-size-fits-all approach, but AI changes everything. Algorithms can analyze a student''s learning pace, preferred modalities, and knowledge gaps to create a completely individualized curriculum. Systems like Khan Academy''s AI tutor already demonstrate that students learn 30-50% faster with adaptive content.\n\n### Natychmiastowa informacja zwrotna\n\nJednym z największych wyzwań tradycyjnej edukacji jest czas oczekiwania na ocenę. AI pozwala na natychmiastową, szczegółową informację zwrotną. Wyobraź sobie pisanie eseju i otrzymanie w czasie rzeczywistym sugestii dotyczących struktury argumentacji, gramatyki i stylu.\n\n### Wyzwania i kontrowersje\n\nNie brakuje też wyzwań. Kwestie prywatności danych uczniów, ryzyko zwiększenia nierówności edukacyjnych czy pytania o rolę nauczyciela w przyszłości – to tematy, które wymagają poważnej debaty społecznej.\n\n### Co czeka nas w przyszłości?\n\nAnalitycy przewidują, że do 2030 roku AI będzie zaangażowana w co najmniej 30% procesów edukacyjnych na świecie. Kluczem będzie nie zastąpienie nauczycieli, ale wyposażenie ich w narzędzia, które pozwolą skupić się na tym, co naprawdę ludzkie – budowaniu relacji, rozwijaniu krytycznego myślenia i inspirowaniu uczniów.\n\nEdukacja przyszłości to symbioza ludzkiej mądrości i obliczeniowej mocy AI.',
1, 47, 312, 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),

(1, '5 technik deep work, które zmienią Twoją produktywność',
'## Głęboka praca w erze rozproszenia\n\nCal Newport w swojej przełomowej książce "Deep Work" opisuje zdolność skupienia się na trudnym zadaniu bez rozproszenia jako jedną z najcenniejszych umiejętności XXI wieku. Oto 5 technik, które pomogą Ci ją opanować.\n\n### 1. Bloki czasowe (Time Blocking)\n\nZamiast reagować na przychodzące zadania, aktywnie planuj swój dzień w blokach po 90-120 minut. Neurobiologia potwierdza, że jest to optymalny czas głębokiej koncentracji przed konieczną przerwą.\n\n### 2. Ritual Startup i Shutdown\n\nStwórz rytuały rozpoczęcia i zakończenia pracy. Coś tak prostego jak parzona kawa i przejrzenie planu dnia może sygnalizować mózgowi przejście w tryb skupienia. Shutdown ritual – na przykład zapisanie jutrzejszych zadań – pozwala na prawdziwe oderwanie się od pracy.\n\n### 3. Digital Minimalism\n\nOgraniczenie powiadomień, mediów społecznościowych i niepotrzebnych narzędzi to fundament deep work. Badania pokazują, że powrót do stanu skupienia po rozproszeniu zajmuje średnio 23 minuty.\n\n### 4. Produktywna medytacja\n\nPodczas spaceru, biegu czy gotowania skupiaj myśli na konkretnym zawodowym problemie. To technika szczególnie przydatna dla tych, którzy mówią, że "nie mają czasu" na myślenie.\n\n### 5. Reguła trudnych rzeczy najpierw\n\nNajważniejsze i najtrudniejsze zadania wykonuj jako pierwsze, zanim energia i siła woli zaczną się wyczerpywać. To prosta zasada, która może zwiększyć Twoją efektywność nawet o 40%.\n\nGłęboka praca to nie luksus – to supermocy w świecie rosnącej powierzchowności.',
2, 89, 567, 1, DATE_SUB(NOW(), INTERVAL 1 DAY)),

(1, 'Jak budować odporną firmę w niepewnych czasach',
'## Resilience w biznesie\n\nŚwiatowe kryzysy ostatnich lat – pandemia, inflacja, geopolityczne napięcia – pokazały dobitnie, że firmy budowane wyłącznie pod kątem optymalizacji, a nie odporności, są niezwykle podatne na wstrząsy. Jak zbudować biznes, który przetrwa burze?\n\n### Dywersyfikacja przychodów\n\nFirmy z jednym strumieniem przychodów są jak jednopunktowe awarie systemu. Amazon, nawet będąc liderem e-commerce, generuje dziś ponad 60% zysku operacyjnego z AWS. Dywersyfikacja to nie rozproszenie – to mądrość strategiczna.\n\n### Zdrowe rezerwy finansowe\n\nAnaliza 10,000 małych i średnich firm wykazała, że te które przetrwały pandemię, miały średnio 4-6 miesięcy kosztów operacyjnych w rezerwie. Zbyt wiele firm traktuje gotówkę jako zasób do natychmiastowego reinwestowania.\n\n### Elastyczna struktura kosztów\n\nRóżnica między kosztami stałymi a zmiennymi ma ogromne znaczenie w czasach kryzysu. Firmy z wysokimi kosztami stałymi tracą elastyczność – rozważ modele oparte na freelancerach, SaaS i outsourcingu dla funkcji niebędących core business.\n\n### Kultura adaptacji\n\nNajodporniejsze firmy to te, w których zmiany są wbudowane w DNA organizacji. Toyota''s Production System, filozofia "kaizen" (ciągłe doskonalenie) – to podejście, które sprawdza się zarówno w fabryce, jak i w software housie.\n\n### Budowanie relacji z klientami\n\nW czasach kryzysu klienci pozostają wierni firmom, z którymi mają silne relacje. NPS (Net Promoter Score) to nie tylko metryka marketingowa – to wskaźnik odporności biznesu.',
3, 62, 428, 1, DATE_SUB(NOW(), INTERVAL 12 HOUR)),

(1, 'Kwantowe obliczenia: co musisz wiedzieć już teraz',
'## Kwantowa rewolucja komputerowa\n\nPodczas gdy większość z nas używa komputerów klasycznych opartych na bitach (0 lub 1), naukowcy i inżynierowie z firm takich jak IBM, Google i IonQ pracują nad maszynami operującymi kubitami – jednostkami, które mogą być jednocześnie 0 i 1.\n\n### Podstawy bez fizyki kwantowej\n\nNie musisz rozumieć mechaniki kwantowej, żeby rozumieć implikacje. Wyobraź sobie labirynt: komputer klasyczny sprawdza ścieżki jedną po drugiej, komputer kwantowy sprawdza je wszystkie jednocześnie. Dla pewnych problemów to różnica między minutami a milionami lat obliczeń.\n\n### Gdzie quantum computing już działa?\n\n**Optymalizacja**: Volkswagen testował kwantową optymalizację ruchu drogowego w Lizbonie. **Chemia**: Symulacja molekuł dla odkrywania nowych leków. **Finanse**: Optymalizacja portfeli inwestycyjnych i wycena derywatów.\n\n### Zagrożenie dla kryptografii\n\nNajpilniejszą kwestią jest "quantum threat" – potencjalna zdolność komputerów kwantowych do złamania RSA, fundamentu dzisiejszego internetu. NIST już standardyzuje post-kwantowe algorytmy kryptograficzne. Twoja firma powinna zacząć myśleć o "crypto-agility" już teraz.\n\n### Kiedy to dotrze do mainstreamu?\n\nEksperci przewidują, że do 2030-2035 roku kwantowe komputery osiągną poziom "quantum advantage" dla praktycznych zastosowań biznesowych. Nie musisz rozumieć fizyki – musisz rozumieć, jak to zmieni Twoją branżę.\n\nEra kwantowa nadchodzi. Pytanie brzmi: czy będziesz gotowy?',
4, 103, 789, 1, DATE_SUB(NOW(), INTERVAL 6 HOUR)),

(1, 'Mindset wzrostu: neurobiologia sukcesu',
'## Twój mózg może się zmienić\n\nCarol Dweck z Uniwersytetu Stanforda spędziła dekady badając, dlaczego niektórzy ludzie kwitną w obliczu wyzwań, podczas gdy inni się załamują. Odpowiedź? Mindset – sposób, w jaki myślimy o naszych zdolnościach.\n\n### Fixed vs Growth Mindset\n\n**Fixed mindset** (nastawienie statyczne): "Albo jestem w tym dobry, albo nie." Porażka jest dowodem na brak talentu. Wyzwania są zagrożeniem.\n\n**Growth mindset** (nastawienie na wzrost): "Mogę rozwinąć swoje umiejętności poprzez wysiłek i strategię." Porażka to informacja zwrotna. Wyzwania to szansa.\n\n### Neurobiologiczne podstawy\n\nBadania neuroobrazowania pokazują, że ludzie z growth mindset dosłownie inaczej przetwarzają błędy. Ich mózgi wykazują większą aktywność w korze przedczołowej (obszar odpowiedzialny za uczenie się) po popełnieniu błędu. Ich mózgi dosłownie "uczą się więcej" z porażek.\n\n### Neuroplastyczność jako fundament\n\nMózg dorosłego człowieka jest znacznie bardziej plastyczny niż sądzono. Nowe połączenia neuronowe tworzą się przez całe życie – pod warunkiem, że zapewnimy właściwe warunki: nowe doświadczenia, sen, aktywność fizyczną i celową praktykę.\n\n### Jak rozwijać growth mindset?\n\n1. **Zmień język wewnętrzny**: "Nie umiem tego" → "Jeszcze nie umiem tego"\n2. **Chwal wysiłek, nie talent**: Zarówno u siebie, jak i u innych\n3. **Szukaj trudnych wyzwań**: Komfort jest wrogiem wzrostu\n4. **Traktuj krytykę jako dar**: Informacja zwrotna to paliwo dla rozwoju\n\nTwój mózg jest nie tyle danym, co dziełem w trakcie powstawania.',
5, 76, 534, 1, DATE_SUB(NOW(), INTERVAL 3 HOUR));

-- Sample user posts
INSERT INTO posts (user_id, title, content, category_id, likes_count, views_count, created_at) VALUES
(2, 'Moje doświadczenia z Python i ML po 5 latach', 
'## Od zera do Machine Learning\n\nKiedy 5 lat temu zaczęłam przygodę z Pythonem, nie miałam pojęcia, że skończy się na modelach ML w produkcji. Chcę podzielić się tym, czego się nauczyłam.\n\n### Najważniejsza lekcja: dane są wszystkim\n\nMożesz mieć najlepszy model na świecie, ale jeśli dane są śmieciowe – wyniki będą śmieciowe. "Garbage in, garbage out" to nie klisza, to prawda objawiona każdego data scientista.\n\n### Stack, który polecam dla początkujących\n\n- **pandas** i **numpy** – absolutne podstawy manipulacji danymi\n- **scikit-learn** – najlepszy punkt startowy dla ML\n- **matplotlib/seaborn** – bo wizualizacja to nie opcja\n- **Jupyter notebooks** – do eksploracji i prototypowania\n\n### Pułapka, w którą wpadłam\n\nPrzez pierwsze dwa lata skupiałam się na algorytmach, zamiast na rozumieniu problemu biznesowego. ML to narzędzie, nie cel sam w sobie.\n\nZ chęcią odpowiem na pytania w komentarzach!',
1, 34, 198, DATE_SUB(NOW(), INTERVAL 18 HOUR)),

(3, 'Jak pozyskałem pierwszych 100 klientów bez budżetu marketingowego',
'## Zero złotych, 100 klientów\n\nKiedy zakładałem swój pierwszy startup, miałem 0 złotych na marketing. Dziś wiem, że to była najlepsza szkoła przedsiębiorczości.\n\n### Metoda 1: Personal branding na LinkedIn\n\nPrzez 6 miesięcy pisałem codziennie jeden post o problemach, które rozwiązuje mój produkt. Nie o produkcie – o PROBLEMACH. To kluczowa różnica.\n\n### Metoda 2: Cold DM z wartością\n\nWysłałem 200 spersonalizowanych wiadomości, oferując bezpłatną analizę konkretnego problemu firmy. 40 odpowiedziało, 15 umówiło się na rozmowę, 8 zostało klientami.\n\n### Metoda 3: Community building\n\nZałożyłem grupę na Facebooku skupioną wokół problemu, nie produktu. 300 członków w ciągu miesiąca, z których 12 zostało płacącymi klientami.\n\nNajwięcej kosztuje czas, ale czas to jedyny zasób, który wszyscy mamy po równo.',
3, 51, 342, DATE_SUB(NOW(), INTERVAL 8 HOUR)),

(4, 'Technika pomodoro nie działa dla każdego – i to jest OK',
'## Mit techniki pomodoro\n\nTechnika pomodoro – 25 minut pracy, 5 minut przerwy – jest przedstawiana jako panaceum na problemy z produktywnością. Po 3 latach eksperymentowania mogę powiedzieć: dla mnie nie działa. I to jest całkowicie w porządku.\n\n### Dlaczego jeden rozmiar nie pasuje wszystkim?\n\nNeurobiologia jest jasna: różne osoby mają różne rytmy skupienia. Część z nas (ja!), po wejściu w stan głębokiego skupienia, potrzebuje znacznie dłuższych bloków – 90-120 minut. Przerwanie po 25 minutach dosłownie niszczy flow state.\n\n### Co zamiast pomodoro?\n\nUltradian rhythm technique – praca w blokach 90-minut, które odpowiadają naturalnym rytmom mózgu. Obserwuj siebie przez tydzień i znajdź swój osobisty wzorzec produktywności.\n\n### Wniosek\n\nNajlepsza technika produktywności to ta, która działa dla CIEBIE. Eksperymentuj, mierz, adaptuj. To jest prawdziwa produktywność.',
2, 28, 187, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- Sample follows
INSERT INTO follows (follower_id, following_id) VALUES
(2, 1), (3, 1), (4, 1),
(2, 3), (3, 2), (4, 2),
(2, 4), (3, 4);
