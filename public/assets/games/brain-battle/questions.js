/**
 * Brain Battle — validated, extensible question bank (Phase 4.6).
 *
 * Each entry contains:
 * - unique id
 * - question text
 * - exactly four unique answer options
 * - correct answer index
 * - category
 * - difficulty
 * - a short explanation of the correct answer
 *
 * Authoring helper: pass the correct answer first, followed by three distractors.
 * The helper deterministically rotates options by question id so the serialized
 * bank does not keep every correct answer at index 0. Runtime shuffling happens
 * again per session in `prepareQuestion()`.
 */

export const CATEGORIES = [
    {
        id: 'all',
        label: 'All Themes',
        shortLabel: 'All Themes',
        description: 'A chaotic mix from every arena. Expect anything.',
        icon: 'all',
        tone: '#a5f3fc',
    },
    {
        id: 'science',
        label: 'Science',
        shortLabel: 'Science',
        description: 'Space, nature, bodies, and how the universe ticks.',
        icon: 'flask',
        tone: '#38cfa3',
    },
    {
        id: 'technology',
        label: 'Technology',
        shortLabel: 'Tech',
        description: 'Code, gadgets, networks, and the internet age.',
        icon: 'chip',
        tone: '#20d9e8',
    },
    {
        id: 'gaming',
        label: 'Gaming',
        shortLabel: 'Gaming',
        description: 'Consoles, classics, mascots, and player lore.',
        icon: 'pad',
        tone: '#ff8ac2',
    },
    {
        id: 'general',
        label: 'General Knowledge',
        shortLabel: 'General',
        description: 'Everyday facts, culture, food, and fun trivia.',
        icon: 'bulb',
        tone: '#ffd166',
    },
    {
        id: 'history',
        label: 'History',
        shortLabel: 'History',
        description: 'People, empires, discoveries, and turning points.',
        icon: 'column',
        tone: '#ff9f6e',
    },
    {
        id: 'geography',
        label: 'Geography',
        shortLabel: 'Geography',
        description: 'Maps, capitals, oceans, and wild landscapes.',
        icon: 'globe',
        tone: '#7cc7ff',
    },
];

export const DIFFICULTIES = ['easy', 'medium', 'hard'];

export const DIFFICULTY_META = {
    easy: { label: 'Easy', tone: '#38cfa3' },
    medium: { label: 'Medium', tone: '#ffd166' },
    hard: { label: 'Hard', tone: '#ff8ac2' },
};

const CATEGORY_IDS = CATEGORIES
    .map((category) => category.id)
    .filter((id) => id !== 'all');

function hashText(text) {
    let hash = 2166136261;
    for (let index = 0; index < text.length; index += 1) {
        hash ^= text.charCodeAt(index);
        hash = Math.imul(hash, 16777619);
    }
    return hash >>> 0;
}

/**
 * Build a question from a correct answer plus three distractors.
 * Options are rotated deterministically so the correct index varies in the bank.
 */
function q(id, category, difficulty, question, correct, wrong, explanation) {
    const baseOptions = [correct, ...wrong];
    const shift = hashText(id) % 4;
    const options = baseOptions.slice(shift).concat(baseOptions.slice(0, shift));
    const correctIndex = (baseOptions.length - shift) % baseOptions.length;

    return {
        id,
        category,
        difficulty,
        question,
        options,
        correct: correctIndex,
        explanation,
    };
}

const SCIENCE = [
    q('sci-001', 'science', 'easy', "Which planet is known as the Red Planet?", "Mars", ["Venus", "Jupiter", "Mercury"], "Iron oxide on its surface gives Mars a reddish color."),
    q('sci-002', 'science', 'easy', "What is the chemical formula for water?", "H2O", ["CO2", "O2", "NaCl"], "A water molecule contains two hydrogen atoms and one oxygen atom."),
    q('sci-003', 'science', 'easy', "Which is the largest planet in our solar system?", "Jupiter", ["Saturn", "Earth", "Neptune"], "Jupiter is a gas giant more than 11 times wider than Earth."),
    q('sci-004', 'science', 'easy', "Which gas do plants absorb from the air for photosynthesis?", "Carbon dioxide", ["Oxygen", "Nitrogen", "Hydrogen"], "Plants take in carbon dioxide and release oxygen during photosynthesis."),
    q('sci-005', 'science', 'easy', "What force pulls objects toward Earth?", "Gravity", ["Magnetism", "Friction", "Inertia"], "Gravity is the attraction between objects with mass."),
    q('sci-006', 'science', 'easy', "What is the largest organ in the human body?", "Skin", ["Liver", "Lungs", "Heart"], "The skin is the body's largest organ and its first line of defense."),
    q('sci-007', 'science', 'medium', "What is the approximate speed of light in a vacuum?", "300,000 km/s", ["30,000 km/s", "3,000 km/s", "3,000,000 km/s"], "Light travels at about 299,792 kilometers per second in a vacuum."),
    q('sci-008', 'science', 'easy', "What is the smallest unit of life?", "Cell", ["Atom", "Molecule", "Organ"], "Cells are the basic building blocks of all living organisms."),
    q('sci-009', 'science', 'easy', "Which planet is famous for its bright, prominent rings?", "Saturn", ["Jupiter", "Uranus", "Neptune"], "Saturn's rings are made mostly of ice and rock particles."),
    q('sci-010', 'science', 'easy', "Which blood cells carry oxygen around the body?", "Red blood cells", ["White blood cells", "Platelets", "Plasma"], "Hemoglobin in red blood cells binds oxygen and transports it."),
    q('sci-011', 'science', 'easy', "At sea level, water boils at what temperature?", "100°C", ["0°C", "50°C", "212°C"], "At standard atmospheric pressure, water boils at 100 degrees Celsius."),
    q('sci-012', 'science', 'medium', "What is the chemical symbol for gold?", "Au", ["Ag", "Fe", "Cu"], "Au comes from aurum, the Latin word for gold."),
    q('sci-013', 'science', 'easy', "Which star is closest to Earth?", "The Sun", ["Sirius", "Proxima Centauri", "Polaris"], "The Sun is the star at the center of our solar system."),
    q('sci-014', 'science', 'easy', "What is Earth's only natural satellite?", "The Moon", ["Mars", "Venus", "Titan"], "The Moon orbits Earth roughly once every 27 days."),
    q('sci-015', 'science', 'easy', "What process do plants use to make food from sunlight?", "Photosynthesis", ["Respiration", "Digestion", "Transpiration"], "Photosynthesis converts light energy into chemical energy."),
    q('sci-016', 'science', 'easy', "What is the largest animal on Earth?", "Blue whale", ["African elephant", "Giraffe", "Ostrich"], "The blue whale is the largest animal known to have ever lived."),
    q('sci-017', 'science', 'easy', "Which gas do humans need to breathe to survive?", "Oxygen", ["Nitrogen", "Carbon dioxide", "Helium"], "Human cells use oxygen to release energy from food."),
    q('sci-018', 'science', 'medium', "What type of rock forms when lava cools and solidifies?", "Igneous", ["Sedimentary", "Metamorphic", "Mineral"], "Igneous rock comes from cooled magma or lava."),
    q('sci-019', 'science', 'medium', "How many bones are in a typical adult human body?", "206", ["300", "150", "208"], "Babies have more bones, but many fuse together as they grow."),
    q('sci-020', 'science', 'medium', "Which science studies weather and the atmosphere?", "Meteorology", ["Geology", "Astronomy", "Ecology"], "Meteorologists study atmospheric conditions and weather patterns."),
    q('sci-021', 'science', 'easy', "What force resists motion between two surfaces?", "Friction", ["Gravity", "Tension", "Buoyancy"], "Friction acts in the opposite direction to sliding or rolling motion."),
    q('sci-022', 'science', 'easy', "Which is the smallest planet in our solar system?", "Mercury", ["Venus", "Mars", "Earth"], "Mercury is the smallest planet and the closest to the Sun."),
    q('sci-023', 'science', 'easy', "What is the hardest natural substance on Earth?", "Diamond", ["Gold", "Quartz", "Iron"], "Diamond scores 10 on the Mohs hardness scale."),
    q('sci-024', 'science', 'medium', "What kind of energy is stored in an object because of its position?", "Potential energy", ["Kinetic energy", "Thermal energy", "Electrical energy"], "A raised object has gravitational potential energy."),
    q('sci-025', 'science', 'medium', "What does DNA stand for?", "Deoxyribonucleic acid", ["Dinucleic acid", "Deoxyribose acid", "Double nucleic acid"], "DNA carries the genetic instructions for living organisms."),
    q('sci-026', 'science', 'easy', "Which organ pumps blood through the body?", "Heart", ["Brain", "Liver", "Kidney"], "The heart is a muscular pump with four chambers."),
    q('sci-027', 'science', 'medium', "Which planet is often called Earth's twin because of its similar size?", "Venus", ["Mars", "Mercury", "Neptune"], "Venus is similar in size to Earth but has a crushing, hot atmosphere."),
    q('sci-028', 'science', 'medium', "Which color of visible light has the longest wavelength?", "Red", ["Blue", "Green", "Violet"], "Red light has longer waves than blue or violet light."),
    q('sci-029', 'science', 'medium', "What is the chemical symbol for sodium?", "Na", ["So", "Sd", "N"], "Na comes from natrium, the Latin name for sodium."),
    q('sci-030', 'science', 'medium', "Which cell structures build proteins?", "Ribosomes", ["Mitochondria", "Nucleus", "Golgi apparatus"], "Ribosomes translate genetic instructions into proteins."),
    q('sci-031', 'science', 'medium', "Which scale is commonly used to measure earthquake magnitude?", "Richter scale", ["Celsius scale", "Beaufort scale", "Mohs scale"], "The Richter scale estimates the energy released by an earthquake."),
    q('sci-032', 'science', 'easy', "Which gas makes up most of Earth's atmosphere?", "Nitrogen", ["Oxygen", "Carbon dioxide", "Argon"], "Nitrogen is about 78 percent of Earth's atmosphere."),
    q('sci-033', 'science', 'easy', "What state of matter is ice?", "Solid", ["Liquid", "Gas", "Plasma"], "Ice is frozen water and keeps a fixed shape."),
    q('sci-034', 'science', 'hard', "What is the scientific study of earthquakes called?", "Seismology", ["Volcanology", "Meteorology", "Hydrology"], "Seismology studies seismic waves and earthquakes."),
    q('sci-035', 'science', 'easy', "What is the center of an atom called?", "Nucleus", ["Electron cloud", "Membrane", "Cytoplasm"], "The nucleus contains protons and neutrons."),
    q('sci-036', 'science', 'hard', "Which blood type is known as the universal donor for red blood cells?", "O negative", ["AB positive", "A positive", "B negative"], "O negative red blood cells can be given to patients of any ABO type."),
    q('sci-037', 'science', 'easy', "What is the pH of pure water?", "7", ["0", "14", "5"], "A pH of 7 is neutral at standard temperature."),
    q('sci-038', 'science', 'medium', "What does a catalyst do in a chemical reaction?", "Speeds it up without being consumed", ["Slows it down permanently", "Adds energy to it", "Changes products into reactants"], "A catalyst lowers the activation energy and is recovered afterward."),
    q('sci-039', 'science', 'easy', "Which cell organelle is known as the powerhouse of the cell?", "Mitochondria", ["Nucleus", "Ribosome", "Vacuole"], "Mitochondria produce most of the cell's usable energy."),
    q('sci-040', 'science', 'easy', "A frog belongs to which animal group?", "Amphibian", ["Reptile", "Mammal", "Fish"], "Frogs are amphibians that can live in water and on land."),
    q('sci-041', 'science', 'hard', "Which planet has a sidereal day longer than its year?", "Venus", ["Mercury", "Mars", "Jupiter"], "Venus rotates so slowly that one sidereal rotation takes longer than one orbit."),
    q('sci-042', 'science', 'easy', "What is the process of liquid water turning into vapor called?", "Evaporation", ["Condensation", "Freezing", "Sublimation"], "Evaporation happens when molecules gain enough energy to escape as gas."),
    q('sci-043', 'science', 'medium', "What is the main gas that makes up the Sun?", "Hydrogen", ["Helium", "Oxygen", "Carbon"], "The Sun fuses hydrogen into helium in its core."),
    q('sci-044', 'science', 'medium', "What is the main cause of ocean tides on Earth?", "The Moon's gravity", ["Earth's rotation", "The Sun's heat", "Ocean currents"], "The Moon's gravitational pull creates the largest tidal bulges."),
    q('sci-045', 'science', 'easy', "Which galaxy do we live in?", "Milky Way", ["Andromeda", "Triangulum", "Whirlpool"], "The Solar System is located in the Milky Way galaxy."),
    q('sci-046', 'science', 'medium', "What is the unit of electric current?", "Ampere", ["Volt", "Watt", "Ohm"], "One ampere is one coulomb of charge flowing per second."),
    q('sci-047', 'science', 'easy', "Which vitamin does skin produce when exposed to sunlight?", "Vitamin D", ["Vitamin C", "Vitamin A", "Vitamin B12"], "Sunlight helps the skin synthesize vitamin D."),
    q('sci-048', 'science', 'medium', "What is the largest internal organ in the human body?", "Liver", ["Heart", "Lungs", "Stomach"], "The liver processes nutrients and filters harmful substances."),
    q('sci-049', 'science', 'easy', "What do bees collect from flowers to make honey?", "Nectar", ["Pollen", "Sap", "Honey"], "Bees collect nectar and transform it into honey."),
    q('sci-050', 'science', 'easy', "Which branch of science studies living things?", "Biology", ["Geology", "Physics", "Chemistry"], "Biology covers the structure, growth, and behavior of living organisms."),
    q('sci-051', 'science', 'medium', "What is the chemical symbol for iron?", "Fe", ["Ir", "In", "F"], "Fe comes from ferrum, the Latin word for iron."),
    q('sci-052', 'science', 'hard', "Which metal is liquid at ordinary room temperature?", "Mercury", ["Iron", "Copper", "Aluminum"], "Mercury is the only metal that is liquid at standard room temperature."),
    q('sci-053', 'science', 'medium', "What type of eclipse happens when the Moon passes between Earth and the Sun?", "Solar eclipse", ["Lunar eclipse", "Planetary transit", "Penumbral eclipse"], "During a solar eclipse, the Moon blocks some or all of the Sun."),
    q('sci-054', 'science', 'easy', "Which planet rotates on its side?", "Uranus", ["Neptune", "Saturn", "Jupiter"], "Uranus has an axial tilt of about 98 degrees."),
    q('sci-055', 'science', 'medium', "What is a pattern of stars in the sky called?", "Constellation", ["Galaxy", "Nebula", "Comet"], "Constellations are human-defined patterns of stars."),
    q('sci-056', 'science', 'easy', "Which planet do we live on?", "Earth", ["Mars", "Venus", "Mercury"], "Earth is the third planet from the Sun and supports life as we know it."),
];

const TECHNOLOGY = [
    q('tec-001', 'technology', 'easy', "What does CPU stand for?", "Central Processing Unit", ["Computer Personal Unit", "Central Program Utility", "Core Processing User"], "The CPU executes instructions and coordinates other hardware."),
    q('tec-002', 'technology', 'easy', "Which HTTP status code means \"Not Found\"?", "404", ["200", "301", "500"], "A 404 response means the server cannot find the requested resource."),
    q('tec-003', 'technology', 'easy', "What does HTML stand for?", "HyperText Markup Language", ["HighText Machine Language", "HyperTool Markup Language", "Home Tool Markup Language"], "HTML describes the structure of web pages."),
    q('tec-004', 'technology', 'medium', "Which company acquired Android in 2005?", "Google", ["Apple", "Microsoft", "Samsung"], "Google acquired Android Inc. and later released the Android platform."),
    q('tec-005', 'technology', 'easy', "What does USB stand for?", "Universal Serial Bus", ["Unified System Board", "Universal System Buffer", "User Serial Bridge"], "USB is a common standard for connecting devices and transferring data."),
    q('tec-006', 'technology', 'easy', "Which two digits are used in binary?", "0 and 1", ["1 and 2", "0 and 9", "A and B"], "Computers represent binary data with off and on states."),
    q('tec-007', 'technology', 'easy', "What does RAM stand for?", "Random Access Memory", ["Read Access Memory", "Rapid Access Module", "Runtime Allocation Memory"], "RAM is fast temporary memory used by running programs."),
    q('tec-008', 'technology', 'easy', "Which device prints text or images onto paper?", "Printer", ["Scanner", "Monitor", "Projector"], "A printer produces a physical copy of digital content."),
    q('tec-009', 'technology', 'medium', "Who is often called the father of the computer?", "Charles Babbage", ["Alan Turing", "Bill Gates", "Steve Jobs"], "Babbage designed the Analytical Engine in the 19th century."),
    q('tec-010', 'technology', 'easy', "What do Wi-Fi signals use to transmit data?", "Radio waves", ["Sound waves", "Light beams", "X-rays"], "Wi-Fi uses radio frequencies to connect devices wirelessly."),
    q('tec-011', 'technology', 'easy', "Which programming language runs natively in web browsers?", "JavaScript", ["Python", "Java", "C++"], "JavaScript is the standard scripting language of the web."),
    q('tec-012', 'technology', 'easy', "What is a software bug?", "An error in a program", ["A type of computer virus", "A hardware upgrade", "A network cable"], "Bugs are defects that cause software to behave incorrectly."),
    q('tec-013', 'technology', 'medium', "What does URL stand for?", "Uniform Resource Locator", ["Universal Reference Link", "Unified Resource Language", "User Routing Locator"], "A URL is the address of a resource on the web."),
    q('tec-014', 'technology', 'easy', "Which company developed Windows?", "Microsoft", ["Apple", "IBM", "Google"], "Microsoft released the first version of Windows in 1985."),
    q('tec-015', 'technology', 'easy', "Which computer part is often called the brain of the computer?", "CPU", ["Monitor", "Keyboard", "Power supply"], "The CPU carries out instructions and performs calculations."),
    q('tec-016', 'technology', 'easy', "What does SSD stand for?", "Solid State Drive", ["Secure System Disk", "Software Storage Device", "Serial Storage Drive"], "An SSD stores data in flash memory with no moving parts."),
    q('tec-017', 'technology', 'easy', "Which protocol adds encryption to web traffic?", "HTTPS", ["HTTP", "FTP", "SMTP"], "HTTPS uses TLS to protect data between a browser and a server."),
    q('tec-018', 'technology', 'medium', "Traditionally, how many bytes are in one kilobyte?", "1,024", ["100", "1,000,000", "512"], "Binary units traditionally use powers of 1024."),
    q('tec-019', 'technology', 'easy', "Which key usually refreshes a web page?", "F5", ["F1", "F9", "F12"], "F5 is the common browser refresh shortcut."),
    q('tec-020', 'technology', 'easy', "What does AI stand for?", "Artificial Intelligence", ["Automated Interface", "Advanced Input", "Adaptive Internet"], "AI refers to systems that perform tasks associated with human intelligence."),
    q('tec-021', 'technology', 'easy', "Which of these is an open-source operating system?", "Linux", ["Windows", "macOS", "iOS"], "Linux source code can be studied, modified, and redistributed."),
    q('tec-022', 'technology', 'medium', "What does GPS stand for?", "Global Positioning System", ["General Positioning Service", "Global Path System", "Geographic Personal Sensor"], "GPS uses satellites to determine location and time."),
    q('tec-023', 'technology', 'medium', "Which color model do screens commonly use?", "RGB", ["CMYK", "HSL", "Pantone"], "Screens combine red, green, and blue light to create colors."),
    q('tec-024', 'technology', 'easy', "What is phishing?", "A fraudulent attempt to steal information", ["A method of speeding up Wi-Fi", "A type of computer printer", "A backup process"], "Phishing tricks people into revealing passwords or other sensitive data."),
    q('tec-025', 'technology', 'easy', "Which programming language is named after a snake?", "Python", ["Ruby", "Perl", "Swift"], "Python was named after the comedy group Monty Python."),
    q('tec-026', 'technology', 'medium', "What does API stand for?", "Application Programming Interface", ["Advanced Program Input", "Automatic Process Interface", "Applied Protocol Integration"], "An API defines how software components communicate."),
    q('tec-027', 'technology', 'easy', "What is cloud computing?", "Delivering computing services over the internet", ["Storing data only on paper", "Using computers during cloudy weather", "A type of hardware cooler"], "Cloud services run on remote servers and are accessed over a network."),
    q('tec-028', 'technology', 'easy', "Which company makes the iPhone?", "Apple", ["Samsung", "Google", "Nokia"], "Apple designs the iPhone and its iOS operating system."),
    q('tec-029', 'technology', 'medium', "What is a firewall used for?", "Filtering network traffic for security", ["Cooling a computer", "Increasing screen brightness", "Backing up files"], "Firewalls block or allow network traffic based on security rules."),
    q('tec-030', 'technology', 'medium', "What does SQL stand for?", "Structured Query Language", ["Simple Question Language", "System Query Logic", "Storage Quick Layer"], "SQL is used to query and manage relational databases."),
    q('tec-031', 'technology', 'medium', "Which number system uses base 16?", "Hexadecimal", ["Binary", "Decimal", "Octal"], "Hexadecimal uses 0-9 and A-F to represent values."),
    q('tec-032', 'technology', 'easy', "What is the main job of a router?", "Directing network traffic", ["Printing documents", "Storing files permanently", "Rendering graphics"], "Routers forward data packets between networks."),
    q('tec-033', 'technology', 'medium', "Which early browser was released by Netscape in 1994?", "Netscape Navigator", ["Internet Explorer", "Google Chrome", "Safari"], "Netscape Navigator helped popularize the early web."),
    q('tec-034', 'technology', 'medium', "What does VPN stand for?", "Virtual Private Network", ["Verified Public Node", "Variable Packet Network", "Virtual Protected Node"], "A VPN encrypts traffic between a device and a remote network."),
    q('tec-035', 'technology', 'easy', "What does open source mean?", "The source code is available to inspect and modify", ["The software is always free of bugs", "The software has no license", "The software only runs online"], "Open-source licenses allow access to and reuse of source code."),
    q('tec-036', 'technology', 'easy', "Which type of storage loses its contents when power is lost?", "RAM", ["SSD", "Hard drive", "USB flash drive"], "RAM is volatile memory used for active data."),
    q('tec-037', 'technology', 'easy', "What does CSS mainly control on a web page?", "Presentation and layout", ["Database queries", "Server routing", "Network security"], "CSS styles colors, spacing, typography, and layout."),
    q('tec-038', 'technology', 'medium', "Who co-founded Apple with Steve Jobs and Ronald Wayne?", "Steve Wozniak", ["Bill Gates", "Paul Allen", "Jack Dorsey"], "Wozniak designed much of Apple's early hardware."),
    q('tec-039', 'technology', 'easy', "What is a pixel?", "The smallest unit of a digital image", ["A type of computer cable", "A network protocol", "A programming language"], "Digital images are made from grids of pixels."),
    q('tec-040', 'technology', 'medium', "What does IoT stand for?", "Internet of Things", ["Input of Technology", "Internet of Tools", "Integrated Online Transfer"], "IoT describes everyday devices connected to the internet."),
    q('tec-041', 'technology', 'easy', "Which file extension is commonly used for JavaScript files?", ".js", [".html", ".css", ".sql"], "JavaScript source files typically use the .js extension."),
    q('tec-042', 'technology', 'easy', "What is two-factor authentication?", "A second verification step at login", ["A way to double internet speed", "Two passwords stored in one file", "A type of firewall"], "2FA combines something you know with another factor such as a code."),
    q('tec-043', 'technology', 'medium', "Who created the Python programming language?", "Guido van Rossum", ["James Gosling", "Bjarne Stroustrup", "Brendan Eich"], "Guido van Rossum began Python in the late 1980s."),
    q('tec-044', 'technology', 'easy', "What does a GPU primarily accelerate?", "Graphics rendering", ["Printing", "Audio recording", "Network routing"], "GPUs process many parallel calculations used in graphics and other workloads."),
    q('tec-045', 'technology', 'medium', "What does a search engine index?", "Web pages and their content", ["Only images", "Only videos", "Only advertisements"], "Search engines build indexes to retrieve relevant pages quickly."),
    q('tec-046', 'technology', 'easy', "Which type of cable transmits data using light?", "Fiber optic", ["Coaxial", "Ethernet copper", "HDMI"], "Fiber-optic cables carry data as pulses of light."),
    q('tec-047', 'technology', 'easy', "What is malware?", "Malicious software", ["A hardware driver", "A type of monitor", "A cloud storage service"], "Malware is software designed to damage or gain unauthorized access."),
    q('tec-048', 'technology', 'easy', "What is a boolean value?", "True or false", ["A decimal number", "A line of text", "An image"], "Boolean values represent two states, usually true and false."),
    q('tec-049', 'technology', 'medium', "What does DNS do?", "Translates domain names into IP addresses", ["Encrypts passwords", "Compresses images", "Backs up databases"], "DNS is the internet's naming system for computers and services."),
    q('tec-050', 'technology', 'easy', "Which company owns YouTube?", "Google", ["Microsoft", "Apple", "Amazon"], "Google acquired YouTube in 2006."),
    q('tec-051', 'technology', 'easy', "What is the smallest unit of digital information?", "Bit", ["Byte", "Pixel", "Megabyte"], "A bit has two possible values, 0 or 1."),
    q('tec-052', 'technology', 'medium', "Which company created the GPT series of models?", "OpenAI", ["IBM", "Adobe", "Intel"], "OpenAI develops the GPT family of language models."),
    q('tec-053', 'technology', 'easy', "What does 5G refer to?", "Fifth-generation mobile networks", ["A five-gigabyte file", "A type of Wi-Fi password", "A monitor resolution"], "5G is the fifth generation of cellular network technology."),
    q('tec-054', 'technology', 'easy', "Which device is primarily used to input text?", "Keyboard", ["Monitor", "Speaker", "Printer"], "A keyboard sends characters and commands to a computer."),
    q('tec-055', 'technology', 'medium', "What is a cookie in a web browser?", "Small data stored by a website", ["A type of virus", "A hardware component", "A programming language"], "Cookies let websites remember state between requests."),
    q('tec-056', 'technology', 'medium', "What does ISP stand for?", "Internet Service Provider", ["Internal System Protocol", "Integrated Software Platform", "Internet Storage Program"], "An ISP supplies internet access to customers."),
    q('tec-057', 'technology', 'medium', "Which tool is used for version control in software development?", "Git", ["Photoshop", "Excel", "Figma"], "Git tracks changes to source code over time."),
    q('tec-058', 'technology', 'hard', "What does a CPU cache store?", "Frequently used data for quick access", ["Permanent backups", "Printed documents", "Only passwords"], "Caches reduce the time the CPU spends waiting for slower memory."),
    q('tec-059', 'technology', 'hard', "Which company published the 2017 Transformer research paper?", "Google", ["Microsoft", "Meta", "Amazon"], "The Transformer paper came from Google researchers and introduced the architecture behind many modern models."),
    q('tec-060', 'technology', 'easy', "Which common file format is used for photographs?", "JPEG", ["MP3", "DOCX", "EXE"], "JPEG is a widely used compressed image format."),
];

const GAMING = [
    q('gam-001', 'gaming', 'easy', "What is the name of Mario's brother?", "Luigi", ["Wario", "Toad", "Yoshi"], "Luigi is Mario's younger brother and frequent co-op partner."),
    q('gam-002', 'gaming', 'easy', "What does Pac-Man eat in the maze?", "Dots and pellets", ["Coins", "Mushrooms", "Bananas"], "Pac-Man clears the maze by eating dots and power pellets."),
    q('gam-003', 'gaming', 'easy', "Which game is famous for its blocky, voxel-based sandbox world?", "Minecraft", ["Tetris", "Pong", "Portal"], "Minecraft lets players build and explore in a world made of blocks."),
    q('gam-004', 'gaming', 'easy', "What kind of animal is Sonic?", "Hedgehog", ["Fox", "Rabbit", "Turtle"], "Sonic the Hedgehog is Sega's fast blue mascot."),
    q('gam-005', 'gaming', 'easy', "Which character is Nintendo's most famous mascot?", "Mario", ["Link", "Kirby", "Pikachu"], "Mario stars in platformers, racing games, and many spin-offs."),
    q('gam-006', 'gaming', 'easy', "What are the falling shapes in Tetris called?", "Tetrominoes", ["Hexagons", "Pixels", "Sprites"], "Each Tetris piece is made of four squares."),
    q('gam-007', 'gaming', 'easy', "What is the famous slogan of Pokémon?", "Gotta catch 'em all", ["Just do it", "Think different", "Level up"], "The phrase became the tagline of the Pokémon franchise."),
    q('gam-008', 'gaming', 'easy', "Who is the main playable hero in The Legend of Zelda?", "Link", ["Zelda", "Ganon", "Navi"], "Link is the hero, while Zelda is the princess of Hyrule."),
    q('gam-009', 'gaming', 'easy', "Which game series features Master Chief?", "Halo", ["Doom", "Gears of War", "Destiny"], "Master Chief is the iconic Spartan protagonist of Halo."),
    q('gam-010', 'gaming', 'easy', "Which game popularized a 100-player battle royale on a colorful island?", "Fortnite", ["Minecraft", "Overwatch", "Roblox"], "Fortnite became a massive battle royale hit after its 2017 launch."),
    q('gam-011', 'gaming', 'easy', "Pong is a very early video game based on which sport?", "Tennis", ["Soccer", "Basketball", "Boxing"], "Pong simulates two paddles hitting a ball back and forth."),
    q('gam-012', 'gaming', 'easy', "Which company created the PlayStation?", "Sony", ["Nintendo", "Microsoft", "Sega"], "Sony launched the original PlayStation in the 1990s."),
    q('gam-013', 'gaming', 'easy', "Which company makes the Xbox?", "Microsoft", ["Sony", "Nintendo", "Valve"], "Microsoft introduced the Xbox in 2001."),
    q('gam-014', 'gaming', 'easy', "In Among Us, what is the hidden role of the player who sabotages the crew?", "Impostor", ["Captain", "Engineer", "Medic"], "The impostor pretends to do tasks while eliminating crewmates."),
    q('gam-015', 'gaming', 'easy', "What is the default male player character in Minecraft called?", "Steve", ["Alex", "Herobrine", "Steve-o"], "Steve is one of Minecraft's default player skins."),
    q('gam-016', 'gaming', 'easy', "Which game series follows the monster hunter Geralt of Rivia?", "The Witcher", ["Elder Scrolls", "Dark Souls", "Dragon Age"], "Geralt is the protagonist of The Witcher games and novels."),
    q('gam-017', 'gaming', 'easy', "Which life-simulation series lets players decorate an island and befriend animal villagers?", "Animal Crossing", ["Stardew Valley", "The Sims", "Harvest Moon"], "Animal Crossing focuses on slow-paced island life and villager friendships."),
    q('gam-018', 'gaming', 'easy', "Which game features the Spartan warrior Kratos?", "God of War", ["Assassin's Creed", "Devil May Cry", "Dark Souls"], "Kratos is the central character of the God of War series."),
    q('gam-019', 'gaming', 'easy', "What is a speedrun?", "Completing a game as fast as possible", ["Playing without taking damage", "Collecting every item", "Finishing a game on hard mode"], "Speedrunners use precise routes and tricks to minimize completion time."),
    q('gam-020', 'gaming', 'easy', "Which dimension in Minecraft contains lava seas and the Nether fortress?", "The Nether", ["The End", "The Overworld", "The Aether"], "The Nether is a dangerous dimension reached through a portal."),
    q('gam-021', 'gaming', 'easy', "What does RPG stand for?", "Role-playing game", ["Rapid Puzzle Game", "Realistic Physics Game", "Random Play Generator"], "RPGs emphasize character progression and narrative roles."),
    q('gam-022', 'gaming', 'easy', "The Elder Scrolls V: Skyrim is set in which province?", "Skyrim", ["Cyrodiil", "Morrowind", "Hammerfell"], "The game takes place in the snowy northern province of Skyrim."),
    q('gam-023', 'gaming', 'easy', "Which Mario Kart item is dropped behind a kart as a slippery trap?", "Banana peel", ["Mushroom", "Coin", "Star"], "Banana peels stay on the track and make racers spin out when hit."),
    q('gam-024', 'gaming', 'easy', "Which princess does Mario often rescue?", "Princess Peach", ["Princess Zelda", "Princess Daisy", "Rosalina"], "Princess Peach rules the Mushroom Kingdom."),
    q('gam-025', 'gaming', 'medium', "Which game features the scientist Gordon Freeman?", "Half-Life", ["Portal", "BioShock", "Doom"], "Gordon Freeman is the silent protagonist of Half-Life."),
    q('gam-026', 'gaming', 'easy', "What does FPS stand for in gaming?", "First-person shooter", ["Fast Player System", "Frame-perfect Start", "Final Player Score"], "FPS games present the action from the player's viewpoint."),
    q('gam-027', 'gaming', 'easy', "Which game series is set in a post-apocalyptic world with underground Vaults?", "Fallout", ["Borderlands", "Metro", "Wasteland"], "Fallout's Vaults are survival shelters built before nuclear war."),
    q('gam-028', 'gaming', 'easy', "In gaming, what is a boss?", "A powerful enemy or challenge", ["The game's main menu", "A type of save file", "A player's starting weapon"], "Bosses usually end a level or story chapter."),
    q('gam-029', 'gaming', 'medium', "Which Nintendo console popularized motion controls with a wand-like remote?", "Wii", ["GameCube", "Switch", "N64"], "The Wii Remote introduced widespread motion-based gaming."),
    q('gam-030', 'gaming', 'easy', "Which game is subtitled Breath of the Wild?", "The Legend of Zelda", ["Fire Emblem", "Xenoblade Chronicles", "Okami"], "Breath of the Wild reimagined the Zelda series with open-world exploration."),
    q('gam-031', 'gaming', 'easy', "Which archaeologist is the hero of Tomb Raider?", "Lara Croft", ["Nathan Drake", "Aloy", "Jill Valentine"], "Lara Croft is an explorer and the face of Tomb Raider."),
    q('gam-032', 'gaming', 'easy', "What does NPC stand for?", "Non-player character", ["New Player Challenge", "Network Protocol Client", "Next Phase Combat"], "NPCs are characters controlled by the game rather than a player."),
    q('gam-033', 'gaming', 'medium', "What does PUBG stand for?", "PlayerUnknown's Battlegrounds", ["Public Ultimate Battle Game", "Player Unlocked Battle Ground", "Professional Unknown Gaming"], "PUBG was one of the earliest massive battle royale hits."),
    q('gam-034', 'gaming', 'medium', "Which game series features the soldier Solid Snake?", "Metal Gear", ["Splinter Cell", "Hitman", "Rainbow Six"], "Solid Snake is the protagonist of many Metal Gear games."),
    q('gam-035', 'gaming', 'easy', "Which puzzle game is built around opening wormholes with a portal gun?", "Portal", ["The Witness", "Baba Is You", "Tetris"], "Portal uses linked orange and blue portals to solve test chambers."),
    q('gam-036', 'gaming', 'easy', "Which farming game was created by ConcernedApe?", "Stardew Valley", ["Animal Crossing", "FarmVille", "Harvest Moon"], "Stardew Valley is a farming and life sim made by Eric Barone."),
    q('gam-037', 'gaming', 'easy', "Which company created the Nintendo Switch?", "Nintendo", ["Sony", "Microsoft", "Sega"], "Nintendo released the hybrid handheld/home console in 2017."),
    q('gam-038', 'gaming', 'easy', "Which character is the protagonist of Red Dead Redemption 2?", "Arthur Morgan", ["John Marston", "Dutch van der Linde", "Jack Marston"], "Arthur Morgan is the central outlaw in Red Dead Redemption 2."),
    q('gam-039', 'gaming', 'easy', "Which game features Ellie as a central character?", "The Last of Us", ["Uncharted", "Days Gone", "Resident Evil"], "Ellie is a key character in The Last of Us series."),
    q('gam-040', 'gaming', 'easy', "What is esports?", "Competitive video gaming", ["A type of fitness app", "A game console brand", "A digital art style"], "Esports are organized competitive video game competitions."),
    q('gam-041', 'gaming', 'medium', "Which game features the hunter Aloy?", "Horizon Zero Dawn", ["Assassin's Creed", "Monster Hunter", "Fable"], "Aloy explores a world overrun by machine creatures."),
    q('gam-042', 'gaming', 'medium', "Which game features the Doom Slayer?", "Doom", ["Quake", "Halo", "Wolfenstein"], "The Doom Slayer battles demons in the Doom series."),
    q('gam-043', 'gaming', 'easy', "Which pink Nintendo character can inhale enemies?", "Kirby", ["Jigglypuff", "Toad", "Yoshi"], "Kirby can swallow foes and copy their abilities."),
    q('gam-044', 'gaming', 'easy', "How many squares are on a standard chessboard?", "64", ["32", "100", "81"], "A chessboard has an 8 by 8 grid of 64 squares."),
    q('gam-045', 'gaming', 'medium', "Which chess piece moves only diagonally?", "Bishop", ["Rook", "Knight", "Pawn"], "Bishops move any number of squares along diagonals."),
    q('gam-046', 'gaming', 'medium', "What defines a roguelike game?", "Procedural levels and permadeath", ["A fixed story with no combat", "Racing against other players", "Only puzzle solving"], "Roguelikes often use random generation and permanent death."),
    q('gam-047', 'gaming', 'hard', "What two game series gave the genre \"metroidvania\" its name?", "Metroid and Castlevania", ["Mega Man and Contra", "Zelda and Mario", "Doom and Quake"], "The term combines Metroid and Castlevania."),
    q('gam-048', 'gaming', 'medium', "Which game features the spiky-haired hero Cloud Strife?", "Final Fantasy VII", ["Dragon Quest", "Kingdom Hearts", "Chrono Trigger"], "Cloud is the protagonist of Final Fantasy VII."),
    q('gam-049', 'gaming', 'medium', "Which treasure hunter is the hero of Uncharted?", "Nathan Drake", ["Lara Croft", "Indiana Jones", "Ezio Auditore"], "Nathan Drake is the lead of the Uncharted series."),
    q('gam-050', 'gaming', 'medium', "Which sci-fi series stars the bounty hunter Samus Aran?", "Metroid", ["Halo", "Star Fox", "Mass Effect"], "Samus Aran is the armored hero of Metroid."),
    q('gam-051', 'gaming', 'easy', "Which orange marsupial stars in his own platformer series?", "Crash Bandicoot", ["Spyro", "Sonic", "Rayman"], "Crash Bandicoot is a platforming mascot created by Naughty Dog."),
    q('gam-052', 'gaming', 'medium', "What is a game engine?", "Software used to build and run games", ["A game controller", "A type of graphics card", "A store for buying games"], "Game engines provide rendering, physics, audio, and other systems."),
    q('gam-053', 'gaming', 'easy', "Which company created the Game Boy?", "Nintendo", ["Sony", "Sega", "Atari"], "Nintendo released the original Game Boy in 1989."),
    q('gam-054', 'gaming', 'medium', "What is a mod in gaming?", "A user-made modification", ["A mandatory update", "A type of cheat code", "A game console accessory"], "Mods can add content, change rules, or improve visuals."),
    q('gam-055', 'gaming', 'medium', "What does permadeath mean?", "Death is permanent", ["Death restarts the level", "Death gives extra lives", "Death only happens once per day"], "In permadeath games, a lost run cannot be reloaded."),
    q('gam-056', 'gaming', 'medium', "Which fighting game series features Ryu and Ken?", "Street Fighter", ["Mortal Kombat", "Tekken", "Super Smash Bros."], "Ryu and Ken are iconic fighters from Street Fighter."),
    q('gam-057', 'gaming', 'medium', "Which battle royale game features Legends such as Wraith and Bangalore?", "Apex Legends", ["Fortnite", "PUBG", "Warzone"], "Apex Legends uses hero characters with unique abilities."),
    q('gam-058', 'gaming', 'easy', "What does GG usually mean in multiplayer games?", "Good game", ["Great graphics", "Get going", "Green goal"], "GG is a common sign-off after a match."),
    q('gam-059', 'gaming', 'medium', "What is a hitbox?", "The area used to detect collisions", ["A game's save menu", "A type of soundtrack", "A player's inventory"], "Hitboxes decide whether attacks, objects, or characters connect."),
    q('gam-060', 'gaming', 'easy', "Which character is the star of the Kirby series?", "Kirby", ["Yoshi", "Pikachu", "Jigglypuff"], "Kirby is a round pink character from Nintendo."),
];

const GENERAL = [
    q('gen-001', 'general', 'easy', "How many continents are there?", "7", ["5", "6", "8"], "The commonly taught continents are Africa, Antarctica, Asia, Europe, North America, Oceania, and South America."),
    q('gen-002', 'general', 'easy', "How many colors are in a rainbow?", "7", ["5", "6", "8"], "The traditional rainbow colors are red, orange, yellow, green, blue, indigo, and violet."),
    q('gen-003', 'general', 'easy', "What is the largest land animal?", "African elephant", ["Giraffe", "Hippopotamus", "Rhinoceros"], "The African elephant is the largest living land animal."),
    q('gen-004', 'general', 'easy', "How many days are in a leap year?", "366", ["365", "364", "367"], "A leap year adds an extra day in February."),
    q('gen-005', 'general', 'easy', "What is the currency of Japan?", "Yen", ["Won", "Yuan", "Ringgit"], "The yen is Japan's official currency."),
    q('gen-006', 'general', 'easy', "Who wrote Romeo and Juliet?", "William Shakespeare", ["Charles Dickens", "Jane Austen", "Mark Twain"], "Shakespeare wrote the tragedy in the 1590s."),
    q('gen-007', 'general', 'easy', "How many sides does a hexagon have?", "6", ["5", "7", "8"], "A regular hexagon has six equal sides."),
    q('gen-008', 'general', 'easy', "What are the primary colors of light?", "Red, green, and blue", ["Red, yellow, and blue", "Cyan, magenta, and yellow", "Black, white, and gray"], "Mixing red, green, and blue light can create white light."),
    q('gen-009', 'general', 'medium', "How many keys does a standard piano have?", "88", ["76", "66", "100"], "Most modern pianos have 52 white keys and 36 black keys."),
    q('gen-010', 'general', 'easy', "What is the largest living bird?", "Ostrich", ["Eagle", "Penguin", "Swan"], "The ostrich is the tallest and heaviest living bird."),
    q('gen-011', 'general', 'easy', "How many minutes are in a full day?", "1,440", ["1,200", "2,000", "720"], "24 hours multiplied by 60 minutes equals 1,440 minutes."),
    q('gen-012', 'general', 'easy', "Who painted the Mona Lisa?", "Leonardo da Vinci", ["Michelangelo", "Raphael", "Vincent van Gogh"], "Da Vinci painted the portrait in the early 1500s."),
    q('gen-013', 'general', 'easy', "What is the main ingredient in guacamole?", "Avocado", ["Tomato", "Cucumber", "Broccoli"], "Guacamole is made primarily from mashed avocados."),
    q('gen-014', 'general', 'easy', "How many legs does a spider have?", "8", ["6", "10", "12"], "Spiders are arachnids and have eight legs."),
    q('gen-015', 'general', 'easy', "What is the square root of 144?", "12", ["10", "14", "16"], "12 multiplied by 12 equals 144."),
    q('gen-016', 'general', 'easy', "Which shape has three sides?", "Triangle", ["Square", "Pentagon", "Circle"], "A triangle is a polygon with three edges and three vertices."),
    q('gen-017', 'general', 'medium', "What is the traditional Latin plural of cactus?", "Cacti", ["Cactuses", "Cactis", "Cactus"], "Cacti follows the Latin plural pattern; cactuses is also accepted in everyday English."),
    q('gen-018', 'general', 'easy', "What is the first month of the year?", "January", ["December", "March", "February"], "January opens the Gregorian calendar year."),
    q('gen-019', 'general', 'easy', "Which meal is typically eaten in the morning?", "Breakfast", ["Dinner", "Supper", "Dessert"], "Breakfast is the first meal of the day."),
    q('gen-020', 'general', 'easy', "How many players from one soccer team are on the field at once?", "11", ["9", "10", "12"], "Each soccer team fields 11 players, including the goalkeeper."),
    q('gen-021', 'general', 'easy', "Which sport uses a shuttlecock?", "Badminton", ["Tennis", "Squash", "Cricket"], "Badminton players hit a shuttlecock over a net."),
    q('gen-022', 'general', 'easy', "Which fruit is long, yellow, and curved?", "Banana", ["Apple", "Orange", "Grape"], "Bananas are botanically berries and grow in hanging bunches."),
    q('gen-023', 'general', 'easy', "What is the currency of the United States?", "Dollar", ["Euro", "Pound", "Peso"], "The U.S. dollar is the country's official currency."),
    q('gen-024', 'general', 'easy', "Who wrote the Harry Potter book series?", "J. K. Rowling", ["Roald Dahl", "C. S. Lewis", "Suzanne Collins"], "Rowling published the first Harry Potter book in 1997."),
    q('gen-025', 'general', 'medium', "What is the main language spoken in Brazil?", "Portuguese", ["Spanish", "French", "English"], "Brazil is the largest Portuguese-speaking country in the world."),
    q('gen-026', 'general', 'easy', "How many wheels does a tricycle have?", "3", ["2", "4", "1"], "The prefix tri- means three."),
    q('gen-027', 'general', 'easy', "What is the tallest living animal?", "Giraffe", ["Elephant", "Ostrich", "Camel"], "Giraffes can grow taller than 5 meters."),
    q('gen-028', 'general', 'easy', "Who is the fairy in Peter Pan?", "Tinker Bell", ["Fairy Godmother", "Blue Fairy", "Tooth Fairy"], "Tinker Bell is Peter Pan's fairy companion."),
    q('gen-029', 'general', 'easy', "Which board game uses houses and hotels?", "Monopoly", ["Clue", "Risk", "Scrabble"], "Monopoly players buy properties and build houses and hotels."),
    q('gen-030', 'general', 'easy', "How many strings does a standard guitar have?", "6", ["4", "5", "8"], "A standard guitar has six strings."),
    q('gen-031', 'general', 'easy', "Which is the largest continent?", "Asia", ["Africa", "North America", "Europe"], "Asia covers about 30 percent of Earth's land area."),
    q('gen-032', 'general', 'easy', "What do you call a baby cat?", "Kitten", ["Puppy", "Calf", "Cub"], "A young cat is called a kitten."),
    q('gen-033', 'general', 'medium', "At what temperature does water boil in Fahrenheit?", "212°F", ["100°F", "180°F", "32°F"], "212 degrees Fahrenheit equals 100 degrees Celsius."),
    q('gen-034', 'general', 'easy', "What color do you get by mixing blue and yellow paint?", "Green", ["Purple", "Orange", "Brown"], "Blue and yellow are primary paint colors that create green."),
    q('gen-035', 'general', 'medium', "Who is the Greek god of the sea?", "Poseidon", ["Zeus", "Hades", "Apollo"], "Poseidon rules the sea, earthquakes, and horses in Greek myth."),
    q('gen-036', 'general', 'easy', "What is the name of the snowman in Frozen?", "Olaf", ["Sven", "Kristoff", "Hans"], "Olaf is the cheerful snowman in Disney's Frozen."),
    q('gen-037', 'general', 'easy', "How many zeros are in one million?", "6", ["3", "9", "12"], "One million is written as 1 followed by six zeros."),
    q('gen-038', 'general', 'easy', "What is the abbreviation for \"et cetera\"?", "etc.", ["ect.", "e.g.", "et al."], "Et cetera is Latin for \"and the rest\"."),
    q('gen-039', 'general', 'easy', "Which instrument is usually played with a bow?", "Violin", ["Trumpet", "Piano", "Flute"], "The violin is a bowed string instrument."),
    q('gen-040', 'general', 'easy', "Which season comes after winter?", "Spring", ["Summer", "Autumn", "Winter"], "Spring follows winter in the temperate seasonal cycle."),
    q('gen-041', 'general', 'easy', "Which fictional city does Batman protect?", "Gotham City", ["Metropolis", "Star City", "Central City"], "Batman protects Gotham City in DC Comics."),
    q('gen-042', 'general', 'easy', "How many rings are in the Olympic symbol?", "5", ["4", "6", "7"], "The five rings represent the five inhabited continents."),
    q('gen-043', 'general', 'easy', "What is ramen?", "A Japanese noodle soup", ["A Korean rice cake", "A Chinese dumpling", "A Thai curry"], "Ramen is a noodle dish that originated in Japan."),
    q('gen-044', 'general', 'easy', "Which fairy tale features a girl with a red hood?", "Little Red Riding Hood", ["Cinderella", "Snow White", "Rapunzel"], "The story follows a girl traveling through the woods in a red hood."),
    q('gen-045', 'general', 'easy', "Which animal is famous for changing color?", "Chameleon", ["Elephant", "Dolphin", "Ostrich"], "Chameleons change color for communication and temperature control."),
    q('gen-046', 'general', 'medium', "What is the official language of Egypt?", "Arabic", ["French", "English", "Turkish"], "Arabic is Egypt's official language."),
    q('gen-047', 'general', 'easy', "What toy spins on a string?", "Yo-yo", ["Kite", "Top", "Marble"], "A yo-yo travels down a string and winds back up."),
    q('gen-048', 'general', 'easy', "How many players from one basketball team are on the court?", "5", ["4", "6", "7"], "Each basketball team has five active players on the court."),
    q('gen-049', 'general', 'medium', "Which month has the shortest name?", "May", ["June", "July", "March"], "May is the only month with a three-letter name."),
    q('gen-050', 'general', 'easy', "What is the common symbol for peace?", "A peace sign", ["A star", "A lightning bolt", "A heart"], "The peace sign is a circle with a vertical line and two downward diagonals."),
    q('gen-051', 'general', 'easy', "Who is the cowboy toy in Toy Story?", "Woody", ["Buzz Lightyear", "Rex", "Slinky Dog"], "Woody is Andy's cowboy doll and the first Toy Story protagonist."),
    q('gen-052', 'general', 'easy', "What is the main ingredient in bread?", "Flour", ["Rice", "Sugar", "Butter"], "Bread is typically made from flour, water, yeast, and salt."),
    q('gen-053', 'general', 'easy', "How many zeros are in one thousand?", "3", ["2", "4", "6"], "One thousand is written as 1 followed by three zeros."),
    q('gen-054', 'general', 'easy', "Which app is famous for short vertical videos?", "TikTok", ["LinkedIn", "Gmail", "Spotify"], "TikTok popularized short-form vertical video feeds."),
    q('gen-055', 'general', 'medium', "What is the name of the coffee shop in Friends?", "Central Perk", ["The Grind", "Java Joe's", "Coffee Central"], "Central Perk is the gang's regular hangout in Friends."),
    q('gen-056', 'general', 'easy', "What is the wizarding school in Harry Potter called?", "Hogwarts", ["Durmstrang", "Beauxbatons", "Ilvermorny"], "Hogwarts School of Witchcraft and Wizardry is in Scotland."),
    q('gen-057', 'general', 'medium', "How many strings does a standard violin have?", "4", ["6", "5", "3"], "A standard violin has four strings tuned in fifths."),
    q('gen-058', 'general', 'easy', "Which company makes LEGO bricks?", "LEGO", ["Mattel", "Hasbro", "Nintendo"], "LEGO is a Danish toy company known for interlocking bricks."),
    q('gen-059', 'general', 'easy', "Which yellow character lives in Bikini Bottom?", "SpongeBob SquarePants", ["Patrick Star", "Squidward", "Plankton"], "SpongeBob is a sea sponge who lives in Bikini Bottom."),
    q('gen-060', 'general', 'easy', "What is the capital of Italy?", "Rome", ["Milan", "Venice", "Naples"], "Rome is Italy's capital and largest city."),
];

const HISTORY = [
    q('his-001', 'history', 'easy', "Who was the first President of the United States?", "George Washington", ["Thomas Jefferson", "Abraham Lincoln", "John Adams"], "Washington served as president from 1789 to 1797."),
    q('his-002', 'history', 'easy', "In which year did World War II end?", "1945", ["1918", "1939", "1950"], "World War II ended in 1945 after the surrender of Germany and Japan."),
    q('his-003', 'history', 'easy', "Which ancient civilization built the pyramids at Giza?", "Ancient Egyptians", ["Ancient Greeks", "Romans", "Mayans"], "The Giza pyramids were built as royal tombs in ancient Egypt."),
    q('his-004', 'history', 'easy', "Which Roman leader was assassinated in 44 BC?", "Julius Caesar", ["Augustus", "Nero", "Marcus Aurelius"], "Caesar was assassinated by a group of senators on the Ides of March."),
    q('his-005', 'history', 'easy', "In which year did the Titanic sink?", "1912", ["1905", "1920", "1898"], "The Titanic struck an iceberg and sank in April 1912."),
    q('his-006', 'history', 'easy', "Who reached the Americas in 1492 while sailing for Spain?", "Christopher Columbus", ["Ferdinand Magellan", "Vasco da Gama", "John Cabot"], "Columbus's voyage opened sustained contact between Europe and the Americas."),
    q('his-007', 'history', 'easy', "Which wall fell in 1989?", "The Berlin Wall", ["The Great Wall", "Hadrian's Wall", "The Iron Curtain"], "The Berlin Wall's fall symbolized the end of the Cold War division in Europe."),
    q('his-008', 'history', 'easy', "Who was the first person to walk on the Moon?", "Neil Armstrong", ["Buzz Aldrin", "Yuri Gagarin", "Michael Collins"], "Armstrong stepped onto the Moon during Apollo 11 in 1969."),
    q('his-009', 'history', 'medium', "In which year did the French Revolution begin?", "1789", ["1776", "1815", "1848"], "The storming of the Bastille took place in 1789."),
    q('his-010', 'history', 'medium', "Which empire was founded by Genghis Khan?", "Mongol Empire", ["Ottoman Empire", "Roman Empire", "Persian Empire"], "Genghis Khan united the Mongol tribes in the early 13th century."),
    q('his-011', 'history', 'medium', "Who was the principal author of the U.S. Declaration of Independence?", "Thomas Jefferson", ["Benjamin Franklin", "John Adams", "George Washington"], "Jefferson drafted the declaration, which was adopted in 1776."),
    q('his-012', 'history', 'easy', "Which ship carried the Pilgrims to North America in 1620?", "Mayflower", ["Santa Maria", "Endeavour", "Beagle"], "The Mayflower brought the Pilgrims to present-day Massachusetts."),
    q('his-013', 'history', 'easy', "Who was the British Prime Minister during most of World War II?", "Winston Churchill", ["Neville Chamberlain", "Clement Attlee", "Margaret Thatcher"], "Churchill led Britain through the war and became a symbol of resistance."),
    q('his-014', 'history', 'medium', "Which ancient city was buried by the eruption of Mount Vesuvius?", "Pompeii", ["Athens", "Carthage", "Troy"], "Pompeii was preserved under volcanic ash after the eruption in 79 AD."),
    q('his-015', 'history', 'medium', "Who was the first emperor of unified China?", "Qin Shi Huang", ["Kublai Khan", "Sun Yat-sen", "Confucius"], "Qin Shi Huang unified China in 221 BC and began the Terracotta Army."),
    q('his-016', 'history', 'medium', "In which year did the Wright brothers make the first powered airplane flight?", "1903", ["1895", "1912", "1920"], "Their first controlled powered flight took place at Kitty Hawk in 1903."),
    q('his-017', 'history', 'medium', "Which British queen ruled for 63 years in the 19th century?", "Queen Victoria", ["Elizabeth I", "Anne", "Mary I"], "Victoria's reign lasted from 1837 to 1901."),
    q('his-018', 'history', 'medium', "Who led the Cuban Revolution that took power in 1959?", "Fidel Castro", ["Che Guevara", "Fulgencio Batista", "Raúl Castro"], "Fidel Castro became Cuba's leader after Batista fled in 1959."),
    q('his-019', 'history', 'easy', "In which country is the Great Wall located?", "China", ["Japan", "India", "Mongolia"], "The Great Wall was built and rebuilt across northern China over centuries."),
    q('his-020', 'history', 'medium', "Which founding document begins with \"We the People\"?", "The U.S. Constitution", ["The Declaration of Independence", "The Bill of Rights", "The Articles of Confederation"], "The Preamble of the Constitution opens with \"We the People\"."),
    q('his-021', 'history', 'medium', "Which U.S. president was assassinated in Dallas in 1963?", "John F. Kennedy", ["Abraham Lincoln", "Franklin D. Roosevelt", "Harry S. Truman"], "Kennedy was shot while riding in a motorcade through Dallas."),
    q('his-022', 'history', 'easy', "Which war was fought between the northern and southern United States?", "The American Civil War", ["The Revolutionary War", "World War I", "The War of 1812"], "The Civil War was fought from 1861 to 1865."),
    q('his-023', 'history', 'medium', "Who was the first female Prime Minister of the United Kingdom?", "Margaret Thatcher", ["Theresa May", "Queen Victoria", "Indira Gandhi"], "Thatcher served as prime minister from 1979 to 1990."),
    q('his-024', 'history', 'medium', "Which ancient Greek city-state was famous for its military discipline?", "Sparta", ["Athens", "Corinth", "Thebes"], "Sparta built its society around a powerful land army."),
    q('his-025', 'history', 'easy', "Who painted the ceiling of the Sistine Chapel?", "Michelangelo", ["Leonardo da Vinci", "Raphael", "Donatello"], "Michelangelo painted the chapel ceiling between 1508 and 1512."),
    q('his-026', 'history', 'medium', "In which country did the Industrial Revolution begin?", "Great Britain", ["France", "Germany", "United States"], "Britain's coal, factories, and transport networks drove early industrialization."),
    q('his-027', 'history', 'easy', "Who led India's nonviolent independence movement?", "Mahatma Gandhi", ["Jawaharlal Nehru", "Subhas Chandra Bose", "Muhammad Ali Jinnah"], "Gandhi championed civil disobedience and nonviolence against British rule."),
    q('his-028', 'history', 'medium', "In which year did the Chernobyl nuclear disaster occur?", "1986", ["1979", "1991", "2001"], "Reactor 4 at Chernobyl exploded in April 1986."),
    q('his-029', 'history', 'medium', "Which pharaoh's tomb was discovered in 1922?", "Tutankhamun", ["Ramesses II", "Cleopatra", "Akhenaten"], "Howard Carter found Tutankhamun's nearly intact tomb in the Valley of the Kings."),
    q('his-030', 'history', 'medium', "Which treaty formally ended World War I?", "Treaty of Versailles", ["Treaty of Paris", "Treaty of Tordesillas", "Treaty of Ghent"], "The Treaty of Versailles was signed in 1919."),
    q('his-031', 'history', 'easy', "Who became South Africa's first president elected after apartheid?", "Nelson Mandela", ["Desmond Tutu", "F. W. de Klerk", "Thabo Mbeki"], "Mandela was elected in 1994 after decades of anti-apartheid activism."),
    q('his-032', 'history', 'medium', "Which explorer led the first expedition to circumnavigate the globe?", "Ferdinand Magellan", ["Christopher Columbus", "James Cook", "Vasco da Gama"], "Magellan's expedition completed the first circumnavigation, though he died during the voyage."),
    q('his-033', 'history', 'medium', "In which year did the Boston Tea Party take place?", "1773", ["1765", "1776", "1789"], "Colonists dumped tea into Boston Harbor to protest British taxation."),
    q('his-034', 'history', 'medium', "Which Roman emperor ordered a wall built across northern Britain?", "Hadrian", ["Augustus", "Nero", "Trajan"], "Hadrian's Wall marked the northern frontier of Roman Britain."),
    q('his-035', 'history', 'hard', "Who was the Soviet leader during the Cuban Missile Crisis?", "Nikita Khrushchev", ["Joseph Stalin", "Leonid Brezhnev", "Mikhail Gorbachev"], "Khrushchev negotiated the withdrawal of Soviet missiles from Cuba in 1962."),
    q('his-036', 'history', 'medium', "Which city was the capital of the Byzantine Empire?", "Constantinople", ["Rome", "Athens", "Alexandria"], "Constantinople was founded as Constantinople and later became Istanbul."),
    q('his-037', 'history', 'medium', "Who wrote the political book The Prince?", "Niccolò Machiavelli", ["Plato", "Aristotle", "Thomas More"], "Machiavelli wrote The Prince in the early 16th century."),
    q('his-038', 'history', 'medium', "Which event triggered the start of World War I?", "The assassination of Archduke Franz Ferdinand", ["The sinking of the Titanic", "The fall of the Berlin Wall", "The Boston Tea Party"], "Ferdinand's assassination in Sarajevo set off a chain of alliances and war."),
    q('his-039', 'history', 'hard', "Who was the first person to sail around the world alone?", "Joshua Slocum", ["Ferdinand Magellan", "Francis Drake", "Amelia Earhart"], "Slocum completed a solo circumnavigation in 1895-1898."),
    q('his-040', 'history', 'medium', "Which ancient wonder stood in Alexandria?", "The Lighthouse of Alexandria", ["The Hanging Gardens", "The Colossus of Rhodes", "The Temple of Artemis"], "The Pharos of Alexandria guided ships for centuries."),
    q('his-041', 'history', 'hard', "Who was the first Tudor king of England?", "Henry VII", ["Henry VIII", "Richard III", "Edward IV"], "Henry VII won the Battle of Bosworth and founded the Tudor dynasty."),
    q('his-042', 'history', 'easy', "In which year did the American Civil War end?", "1865", ["1861", "1870", "1859"], "The Confederate surrender at Appomattox occurred in 1865."),
    q('his-043', 'history', 'easy', "Which U.S. president issued the Emancipation Proclamation?", "Abraham Lincoln", ["George Washington", "Ulysses S. Grant", "Andrew Jackson"], "Lincoln's 1863 proclamation declared enslaved people in Confederate states free."),
    q('his-044', 'history', 'medium', "Which Greek philosopher was a student of Socrates?", "Plato", ["Aristotle", "Pythagoras", "Epicurus"], "Plato studied under Socrates and later taught Aristotle."),
    q('his-045', 'history', 'medium', "Which empire captured Constantinople in 1453?", "The Ottoman Empire", ["The Byzantine Empire", "The Roman Empire", "The Mongol Empire"], "Ottoman forces under Mehmed II captured the city in 1453."),
    q('his-046', 'history', 'medium', "Who was the first woman to win a Nobel Prize?", "Marie Curie", ["Rosalind Franklin", "Ada Lovelace", "Dorothy Hodgkin"], "Curie won the Physics Prize in 1903 and the Chemistry Prize in 1911."),
    q('his-047', 'history', 'easy', "Which conflict was known as the Great War before World War II?", "World War I", ["The Napoleonic Wars", "The Crimean War", "The Cold War"], "World War I was widely called the Great War at the time."),
    q('his-048', 'history', 'easy', "Who was the leader of Nazi Germany?", "Adolf Hitler", ["Joseph Stalin", "Benito Mussolini", "Winston Churchill"], "Hitler led Germany from 1933 to 1945."),
    q('his-049', 'history', 'easy', "Which country gifted the Statue of Liberty to the United States?", "France", ["Britain", "Spain", "Italy"], "France presented the statue in 1886 to celebrate friendship and liberty."),
    q('his-050', 'history', 'medium', "Who was the first person to reach the South Pole?", "Roald Amundsen", ["Robert Falcon Scott", "Ernest Shackleton", "Edmund Hillary"], "Amundsen's Norwegian team reached the pole in 1911."),
    q('his-051', 'history', 'medium', "Which revolution overthrew the Russian monarchy in 1917?", "The Russian Revolution", ["The French Revolution", "The Industrial Revolution", "The Cuban Revolution"], "The Russian Revolution ended centuries of tsarist rule."),
    q('his-052', 'history', 'medium', "Who was the first president of Indonesia?", "Sukarno", ["Suharto", "B. J. Habibie", "Megawati Sukarnoputri"], "Sukarno proclaimed Indonesian independence in 1945 and led the new republic."),
    q('his-053', 'history', 'medium', "Which Babylonian king created one of the earliest known written law codes?", "Hammurabi", ["Nebuchadnezzar II", "Sargon", "Gilgamesh"], "Hammurabi's Code was inscribed on a stone stele around 1750 BC."),
    q('his-054', 'history', 'medium', "Which British monarch ruled during the American Revolution?", "King George III", ["King Henry VIII", "Queen Victoria", "King James I"], "George III was king when the American colonies declared independence."),
    q('his-055', 'history', 'medium', "Which city hosted the first modern Olympic Games in 1896?", "Athens", ["Paris", "London", "Rome"], "Athens hosted the first modern Olympics in 1896."),
    q('his-056', 'history', 'medium', "Who was the first emperor of Rome?", "Augustus", ["Julius Caesar", "Nero", "Trajan"], "Augustus became Rome's first emperor after the fall of the Republic."),
    q('his-057', 'history', 'hard', "Which ancient civilization developed cuneiform writing?", "The Sumerians", ["The Egyptians", "The Greeks", "The Persians"], "Sumerians in Mesopotamia created cuneiform around 3200 BC."),
    q('his-058', 'history', 'medium', "Who was the first woman to fly solo across the Atlantic Ocean?", "Amelia Earhart", ["Bessie Coleman", "Harriet Quimby", "Jacqueline Cochran"], "Earhart completed the solo transatlantic flight in 1932."),
];

const GEOGRAPHY = [
    q('geo-001', 'geography', 'easy', "What is the capital of Japan?", "Tokyo", ["Kyoto", "Osaka", "Seoul"], "Tokyo has been Japan's capital since the Meiji Restoration."),
    q('geo-002', 'geography', 'easy', "Which river flows through Egypt?", "Nile", ["Amazon", "Danube", "Ganges"], "The Nile flows north through Egypt into the Mediterranean Sea."),
    q('geo-003', 'geography', 'easy', "Which ocean is the largest?", "Pacific Ocean", ["Atlantic Ocean", "Indian Ocean", "Arctic Ocean"], "The Pacific covers about one-third of Earth's surface."),
    q('geo-004', 'geography', 'easy', "What is the capital of Australia?", "Canberra", ["Sydney", "Melbourne", "Perth"], "Canberra was purpose-built as Australia's capital."),
    q('geo-005', 'geography', 'easy', "On which continent is the Sahara Desert?", "Africa", ["Asia", "Australia", "South America"], "The Sahara stretches across northern Africa."),
    q('geo-006', 'geography', 'medium', "Mount Everest lies on the border of Nepal and which country?", "China", ["India", "Bhutan", "Pakistan"], "Everest sits on the Nepal-China border in the Himalayas."),
    q('geo-007', 'geography', 'easy', "Which country is shaped like a boot?", "Italy", ["Spain", "Greece", "Portugal"], "Italy's long peninsula resembles a boot kicking an island."),
    q('geo-008', 'geography', 'easy', "What is the capital of Canada?", "Ottawa", ["Toronto", "Vancouver", "Montreal"], "Ottawa is Canada's capital in the province of Ontario."),
    q('geo-009', 'geography', 'easy', "Which country contains most of the Amazon rainforest?", "Brazil", ["Peru", "Colombia", "Bolivia"], "About 60 percent of the Amazon rainforest lies in Brazil."),
    q('geo-010', 'geography', 'easy', "Which U.S. state is the largest by area?", "Alaska", ["Texas", "California", "Montana"], "Alaska is more than twice the size of Texas."),
    q('geo-011', 'geography', 'medium', "Which lake is famous for its extremely high salt content?", "The Dead Sea", ["Lake Victoria", "Lake Superior", "Lake Baikal"], "The Dead Sea is a salt lake bordering Jordan and Israel."),
    q('geo-012', 'geography', 'easy', "What is the capital of Brazil?", "Brasília", ["Rio de Janeiro", "São Paulo", "Salvador"], "Brasília became Brazil's capital in 1960."),
    q('geo-013', 'geography', 'easy', "Which river runs through Paris?", "Seine", ["Thames", "Danube", "Rhine"], "The Seine flows through Paris and into the English Channel."),
    q('geo-014', 'geography', 'easy', "Which country is home to kangaroos in the wild?", "Australia", ["New Zealand", "South Africa", "Argentina"], "Kangaroos are marsupials native to Australia."),
    q('geo-015', 'geography', 'easy', "Which is the largest hot desert in the world?", "Sahara", ["Gobi", "Kalahari", "Mojave"], "The Sahara is the largest hot desert, covering much of North Africa."),
    q('geo-016', 'geography', 'easy', "What is the capital of Egypt?", "Cairo", ["Alexandria", "Luxor", "Giza"], "Cairo is Egypt's capital and largest city."),
    q('geo-017', 'geography', 'easy', "On which continent are the Andes Mountains?", "South America", ["North America", "Africa", "Asia"], "The Andes run along the western edge of South America."),
    q('geo-018', 'geography', 'medium', "Which country is the city of Marrakech in?", "Morocco", ["Algeria", "Tunisia", "Egypt"], "Marrakech is a major city in Morocco."),
    q('geo-019', 'geography', 'medium', "Which mountain range separates Europe from Asia?", "Ural Mountains", ["Alps", "Caucasus", "Pyrenees"], "The Urals are a traditional boundary between Europe and Asia."),
    q('geo-020', 'geography', 'easy', "What is the capital of Germany?", "Berlin", ["Munich", "Hamburg", "Frankfurt"], "Berlin became the capital of reunified Germany in 1990."),
    q('geo-021', 'geography', 'easy', "Which island country lies southeast of India?", "Sri Lanka", ["Maldives", "Madagascar", "Mauritius"], "Sri Lanka is an island nation in the Indian Ocean."),
    q('geo-022', 'geography', 'easy', "Which country has the Great Barrier Reef?", "Australia", ["Indonesia", "Philippines", "Mexico"], "The Great Barrier Reef lies off the coast of Queensland, Australia."),
    q('geo-023', 'geography', 'easy', "What is the capital of Spain?", "Madrid", ["Barcelona", "Seville", "Valencia"], "Madrid is Spain's capital and largest city."),
    q('geo-024', 'geography', 'medium', "Which is the largest freshwater lake by surface area?", "Lake Superior", ["Lake Victoria", "Lake Baikal", "Lake Michigan"], "Lake Superior has the largest surface area of any freshwater lake."),
    q('geo-025', 'geography', 'easy', "Which country is home to Machu Picchu?", "Peru", ["Chile", "Bolivia", "Ecuador"], "Machu Picchu is an Inca citadel in the Andes of Peru."),
    q('geo-026', 'geography', 'medium', "Which strait separates Europe from Africa?", "Strait of Gibraltar", ["Bering Strait", "Strait of Malacca", "Bosporus"], "The Strait of Gibraltar connects the Atlantic and Mediterranean."),
    q('geo-027', 'geography', 'easy', "What is the capital of South Korea?", "Seoul", ["Busan", "Incheon", "Pyongyang"], "Seoul is South Korea's capital and largest city."),
    q('geo-028', 'geography', 'medium', "Which country contains the city of Timbuktu?", "Mali", ["Niger", "Chad", "Sudan"], "Timbuktu is a historic city in Mali near the Niger River."),
    q('geo-029', 'geography', 'easy', "Which country has the most land area?", "Russia", ["Canada", "China", "United States"], "Russia covers more than 17 million square kilometers."),
    q('geo-030', 'geography', 'easy', "Which continent has the most countries?", "Africa", ["Asia", "Europe", "South America"], "Africa has 54 recognized countries."),
    q('geo-031', 'geography', 'easy', "What is the capital of Mexico?", "Mexico City", ["Guadalajara", "Monterrey", "Cancún"], "Mexico City is the capital and one of the largest cities in the Americas."),
    q('geo-032', 'geography', 'medium', "Which European country is famous for its fjords?", "Norway", ["Denmark", "Netherlands", "Poland"], "Norway's deep coastal fjords were carved by glaciers."),
    q('geo-033', 'geography', 'easy', "Which is the longest river in South America?", "Amazon", ["Paraná", "Orinoco", "São Francisco"], "The Amazon is the largest river by discharge and among the longest."),
    q('geo-034', 'geography', 'easy', "Which country is both a continent and an island?", "Australia", ["Greenland", "Madagascar", "New Zealand"], "Australia is the only country that covers an entire continent."),
    q('geo-035', 'geography', 'easy', "What is the capital of India?", "New Delhi", ["Mumbai", "Kolkata", "Chennai"], "New Delhi is the capital of India and part of the National Capital Territory."),
    q('geo-036', 'geography', 'easy', "Which sea lies between Europe and Africa?", "Mediterranean Sea", ["Red Sea", "Black Sea", "Baltic Sea"], "The Mediterranean separates southern Europe from northern Africa."),
    q('geo-037', 'geography', 'medium', "Which country has the city of Istanbul on two continents?", "Turkey", ["Greece", "Egypt", "Russia"], "Istanbul spans both Europe and Asia across the Bosporus."),
    q('geo-038', 'geography', 'easy', "Which U.S. state is known as the Sunshine State?", "Florida", ["California", "Hawaii", "Texas"], "Florida's warm climate and tourism earned it the nickname."),
    q('geo-039', 'geography', 'easy', "Which country is home to the Eiffel Tower?", "France", ["Belgium", "Italy", "Switzerland"], "The Eiffel Tower stands in Paris, France."),
    q('geo-040', 'geography', 'easy', "Which ocean lies between Africa and Australia?", "Indian Ocean", ["Atlantic Ocean", "Pacific Ocean", "Southern Ocean"], "The Indian Ocean is the third-largest ocean."),
    q('geo-041', 'geography', 'easy', "What is the capital of Argentina?", "Buenos Aires", ["Córdoba", "Rosario", "Mendoza"], "Buenos Aires is Argentina's capital and largest city."),
    q('geo-042', 'geography', 'medium', "What is the highest mountain in Africa?", "Kilimanjaro", ["Mount Kenya", "Mount Elbrus", "Mount Stanley"], "Kilimanjaro rises 5,895 meters above sea level in Tanzania."),
    q('geo-043', 'geography', 'easy', "Which country is the city of Kyoto in?", "Japan", ["China", "South Korea", "Vietnam"], "Kyoto was Japan's capital for more than a thousand years."),
    q('geo-044', 'geography', 'medium', "Which canal connects the Atlantic and Pacific oceans?", "Panama Canal", ["Suez Canal", "Kiel Canal", "Corinth Canal"], "The Panama Canal cuts across the Isthmus of Panama."),
    q('geo-045', 'geography', 'easy', "Which country is the smallest by area?", "Vatican City", ["Monaco", "San Marino", "Liechtenstein"], "Vatican City is the smallest sovereign state in the world."),
    q('geo-046', 'geography', 'easy', "Which country is home to the ancient city of Petra?", "Jordan", ["Lebanon", "Syria", "Israel"], "Petra was carved into rose-colored cliffs in southern Jordan."),
    q('geo-047', 'geography', 'easy', "Which river flows through London?", "Thames", ["Seine", "Elbe", "Mersey"], "The Thames flows through London and into the North Sea."),
    q('geo-048', 'geography', 'easy', "Which country has the city of Cape Town?", "South Africa", ["Nigeria", "Kenya", "Namibia"], "Cape Town is South Africa's legislative capital."),
    q('geo-049', 'geography', 'medium', "Which continent is Greenland geographically part of?", "North America", ["Europe", "Asia", "Antarctica"], "Greenland lies in North America, though it is politically connected to Denmark."),
    q('geo-050', 'geography', 'easy', "What is the capital of Russia?", "Moscow", ["Saint Petersburg", "Kiev", "Novosibirsk"], "Moscow is Russia's capital and largest city."),
    q('geo-051', 'geography', 'easy', "Which country is known as the Land of the Rising Sun?", "Japan", ["China", "Thailand", "South Korea"], "Japan's name, Nihon, means \"origin of the sun\"."),
    q('geo-052', 'geography', 'easy', "Which country is the city of Barcelona in?", "Spain", ["Portugal", "France", "Italy"], "Barcelona is the capital of Catalonia in Spain."),
    q('geo-053', 'geography', 'medium', "Which sea lies between Italy and the Balkans?", "Adriatic Sea", ["Tyrrhenian Sea", "Aegean Sea", "Ionian Sea"], "The Adriatic separates the Italian Peninsula from the Balkan Peninsula."),
    q('geo-054', 'geography', 'easy', "Which country has the city of Vancouver?", "Canada", ["United States", "Australia", "New Zealand"], "Vancouver is a major city in British Columbia, Canada."),
    q('geo-055', 'geography', 'easy', "Which is the largest country in South America?", "Brazil", ["Argentina", "Peru", "Colombia"], "Brazil covers almost half of South America's land area."),
    q('geo-056', 'geography', 'easy', "What is the largest island in the world?", "Greenland", ["New Guinea", "Borneo", "Madagascar"], "Greenland is the world's largest island that is not a continent."),
    q('geo-057', 'geography', 'medium', "What is the longest river in Europe?", "Volga", ["Danube", "Rhine", "Dnieper"], "The Volga flows through western Russia into the Caspian Sea."),
    q('geo-058', 'geography', 'medium', "What is the highest mountain in North America?", "Denali", ["Mount Whitney", "Mount Logan", "Pico de Orizaba"], "Denali in Alaska rises 6,190 meters."),
    q('geo-059', 'geography', 'medium', "What is the largest lake in Africa?", "Lake Victoria", ["Lake Tanganyika", "Lake Malawi", "Lake Chad"], "Lake Victoria is Africa's largest lake by surface area."),
    q('geo-060', 'geography', 'medium', "Which country has the longest coastline?", "Canada", ["Russia", "Australia", "Indonesia"], "Canada's coastline borders the Atlantic, Pacific, and Arctic oceans."),
    q('geo-061', 'geography', 'easy', "Which city is nicknamed the Big Apple?", "New York City", ["Chicago", "Los Angeles", "Boston"], "New York City has been called the Big Apple since the 1920s."),
    q('geo-062', 'geography', 'easy', "Which country has the city of Dubai?", "United Arab Emirates", ["Saudi Arabia", "Qatar", "Oman"], "Dubai is one of the seven emirates of the UAE."),
    q('geo-063', 'geography', 'medium', "What is the capital of Portugal?", "Lisbon", ["Porto", "Madrid", "Coimbra"], "Lisbon is Portugal's capital and largest city."),
    q('geo-064', 'geography', 'easy', "What is the capital of Thailand?", "Bangkok", ["Phuket", "Chiang Mai", "Pattaya"], "Bangkok is Thailand's capital and largest city."),
    q('geo-065', 'geography', 'medium', "What is the capital of Kenya?", "Nairobi", ["Mombasa", "Kisumu", "Nakuru"], "Nairobi is Kenya's capital and largest city."),
];

export const QUESTIONS = [
    ...SCIENCE,
    ...TECHNOLOGY,
    ...GAMING,
    ...GENERAL,
    ...HISTORY,
    ...GEOGRAPHY,
];

const NORMALIZE_PATTERN = /[^a-z0-9]+/g;

function normalizeText(value) {
    return String(value)
        .toLowerCase()
        .replace(NORMALIZE_PATTERN, ' ')
        .trim();
}

/**
 * Validate the bank at module load and in automated QA.
 * @param {Array<object>} bank
 * @returns {{ ok: boolean, errors: string[], count: number, distribution: Record<string, number> }}
 */
export function validateQuestionBank(bank = QUESTIONS) {
    const errors = [];
    const ids = new Set();
    const prompts = new Map();
    const distribution = {};

    if (!Array.isArray(bank) || bank.length < 300) {
        errors.push(`Question bank must contain at least 300 entries; found ${Array.isArray(bank) ? bank.length : 0}.`);
    }

    bank.forEach((entry, index) => {
        const label = entry && entry.id ? entry.id : `index ${index}`;
        if (!entry || typeof entry !== 'object') {
            errors.push(`Question ${label} is not an object.`);
            return;
        }

        if (typeof entry.id !== 'string' || entry.id.trim() === '') {
            errors.push(`Question ${label} is missing a non-empty string id.`);
        } else if (ids.has(entry.id)) {
            errors.push(`Question id "${entry.id}" is duplicated.`);
        } else {
            ids.add(entry.id);
        }

        if (typeof entry.question !== 'string' || entry.question.trim().length < 8) {
            errors.push(`Question ${label} has missing or too-short question text.`);
        } else {
            const promptKey = normalizeText(entry.question);
            if (prompts.has(promptKey)) {
                errors.push(`Question ${label} duplicates question text from ${prompts.get(promptKey)}.`);
            } else {
                prompts.set(promptKey, label);
            }
        }

        if (!CATEGORY_IDS.includes(entry.category)) {
            errors.push(`Question ${label} has invalid category "${entry.category}".`);
        } else {
            distribution[entry.category] = (distribution[entry.category] || 0) + 1;
        }

        if (!DIFFICULTIES.includes(entry.difficulty)) {
            errors.push(`Question ${label} has invalid difficulty "${entry.difficulty}".`);
        }

        if (!Array.isArray(entry.options) || entry.options.length !== 4) {
            errors.push(`Question ${label} must have exactly four options.`);
        } else {
            const uniqueOptions = new Set(entry.options.map((option) => normalizeText(option)));
            if (uniqueOptions.size !== 4) {
                errors.push(`Question ${label} has duplicate or empty answer options.`);
            }
            entry.options.forEach((option) => {
                if (typeof option !== 'string' || option.trim() === '') {
                    errors.push(`Question ${label} contains a blank answer option.`);
                }
            });
        }

        if (!Number.isInteger(entry.correct) || entry.correct < 0 || entry.correct > 3) {
            errors.push(`Question ${label} has an invalid correct answer index.`);
        }

        if (typeof entry.explanation !== 'string' || entry.explanation.trim().length < 10) {
            errors.push(`Question ${label} needs a short explanation.`);
        }
    });

    return {
        ok: errors.length === 0,
        errors,
        count: Array.isArray(bank) ? bank.length : 0,
        distribution,
    };
}

/**
 * @returns {Record<string, number>}
 */
export function getCategoryCounts(bank = QUESTIONS) {
    const counts = { all: bank.length };
    CATEGORY_IDS.forEach((id) => {
        counts[id] = bank.filter((question) => question.category === id).length;
    });
    return counts;
}

export function getCategoryMeta(categoryId) {
    return CATEGORIES.find((category) => category.id === categoryId) || CATEGORIES[0];
}

/**
 * Shuffle with Fisher-Yates. Accepts an optional random function for tests.
 * @template T
 * @param {T[]} items
 * @param {() => number} rng
 * @returns {T[]}
 */
export function shuffle(items, rng = Math.random) {
    const copy = items.slice();
    for (let index = copy.length - 1; index > 0; index -= 1) {
        const swapIndex = Math.floor(rng() * (index + 1));
        const temp = copy[index];
        copy[index] = copy[swapIndex];
        copy[swapIndex] = temp;
    }
    return copy;
}

const RECENT_STORAGE_KEY = 'pg_brain_recent_questions_v1';
const RECENT_LIMIT = 120;

function readRecentIds() {
    try {
        const raw = window.localStorage.getItem(RECENT_STORAGE_KEY);
        if (!raw) {
            return [];
        }
        const parsed = JSON.parse(raw);
        return Array.isArray(parsed) ? parsed.filter((id) => typeof id === 'string') : [];
    } catch (_error) {
        return [];
    }
}

/**
 * Remember a bounded set of recently served question ids. This is best-effort
 * session variety across visits, never question correctness or player identity.
 * @param {string[]} questionIds
 */
export function rememberRecentQuestions(questionIds) {
    try {
        const merged = [...questionIds, ...readRecentIds()].filter((id, index, list) => list.indexOf(id) === index);
        window.localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify(merged.slice(0, RECENT_LIMIT)));
    } catch (_error) {
        // Storage can be blocked; question variety degrades gracefully.
    }
}

/**
 * Build a randomized, non-repeating deck for one run. Unseen questions are
 * placed before recently seen ones, then the whole group is shuffled.
 * When the deck is exhausted, `nextQuestionFromDeck()` reshuffles the same pool.
 * @param {string} categoryId
 * @param {Array<object>} bank
 * @param {() => number} rng
 * @returns {Array<object>}
 */
export function createQuestionDeck(categoryId, bank = QUESTIONS, rng = Math.random) {
    const target = categoryId && categoryId !== 'all' ? categoryId : null;
    const eligible = bank.filter((question) => !target || question.category === target);
    if (eligible.length === 0) {
        return [];
    }

    const recent = new Set(readRecentIds());
    const fresh = eligible.filter((question) => !recent.has(question.id));
    const familiar = eligible.filter((question) => recent.has(question.id));

    return [
        ...shuffle(fresh, rng),
        ...shuffle(familiar, rng),
    ];
}

/**
 * Deterministic fallback deck used after a run has consumed the whole pool.
 * Bank order is stable; the deck starts after the most recently served id so
 * the exhausted pool never immediately repeats the same question.
 * @param {string} categoryId
 * @param {Array<object>} bank
 * @param {string|null} lastQuestionId
 * @returns {Array<object>}
 */
export function createFallbackDeck(categoryId, bank = QUESTIONS, lastQuestionId = null) {
    const target = categoryId && categoryId !== 'all' ? categoryId : null;
    const eligible = bank.filter((question) => !target || question.category === target);
    if (!lastQuestionId) {
        return eligible.slice();
    }

    const lastIndex = eligible.findIndex((question) => question.id === lastQuestionId);
    if (lastIndex < 0) {
        return eligible.slice();
    }

    return eligible.slice(lastIndex + 1).concat(eligible.slice(0, lastIndex + 1));
}

/**
 * Randomize answer options while preserving which one is correct.
 * @param {object} question
 * @param {() => number} rng
 */
export function prepareQuestion(question, rng = Math.random) {
    const answers = shuffle(
        question.options.map((text, index) => ({
            text,
            isCorrect: index === question.correct,
        })),
        rng
    );

    return {
        ...question,
        answers,
        correctAnswerText: question.options[question.correct],
    };
}
