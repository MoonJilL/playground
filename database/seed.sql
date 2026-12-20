-- PLAYGROUND INITIAL SEED DATA
-- Import after database/schema.sql.
-- Safe for initial setup; category/game slugs are unique.

INSERT INTO `categories` (`name`, `slug`, `description`) VALUES
('Adventure', 'adventure', 'Explore worlds, complete objectives, and overcome challenges.'),
('Arcade', 'arcade', 'Quick games focused on reflexes and high scores.'),
('Puzzle', 'puzzle', 'Solve challenges using logic and strategy.'),
('Action', 'action', 'Fast-paced games that test timing and reaction.'),
('Quiz', 'quiz', 'Test knowledge with timed questions.'),
('Party', 'party', 'Multiplayer social games for playing together in a room.');

INSERT INTO `games`
(`category_id`, `title`, `slug`, `description`, `instructions`, `controls`, `thumbnail`, `game_path`, `is_active`, `is_featured`, `sort_order`)
VALUES
((SELECT id FROM categories WHERE slug = 'adventure'), 'Dungeon Escape', 'dungeon-escape',
 'Explore a dungeon, avoid hazards, and find the exit.',
 'Navigate through the dungeon rooms, collect treasures and keys, avoid traps and patrolling hazards, and reach the exit portal to maximize your score.',
 'Desktop: Arrow keys or WASD to move, P or Esc to pause. Mobile: On-screen joystick and attack button.',
 'public/assets/images/games/dungeon-escape.webp', 'games/dungeon-escape/index.php', 1, 1, 1),

((SELECT id FROM categories WHERE slug = 'arcade'), 'Pixel Jumper', 'pixel-jumper',
 'Jump across platforms, avoid obstacles, and reach a new high score.',
 'Run and jump across platforms, collect coins, and avoid falling or hitting obstacles to keep your run going.',
 'Desktop: Arrow keys or A/D to move, Space/W/Up to jump, P to pause. Mobile: On-screen left, right, and jump buttons.',
 'public/assets/images/games/pixel-jumper.webp', 'games/pixel-jumper/index.php', 1, 1, 2),

((SELECT id FROM categories WHERE slug = 'arcade'), 'Snake Reloaded', 'snake-reloaded',
 'Guide the snake, collect items, and avoid crashing.',
 'Guide the snake around the arena to eat food items and grow longer while avoiding the walls and your own body.',
 'Desktop: Arrow keys or WASD to steer, Space or P to pause. Mobile: Swipe or on-screen directional buttons.',
 'public/assets/images/games/snake-reloaded.webp', 'games/snake-reloaded/index.php', 1, 0, 3),

((SELECT id FROM categories WHERE slug = 'puzzle'), 'Gem Match', 'gem-match',
 'Match colorful gems and earn points through clever moves.',
 'Swap adjacent gems to form lines of three or more matching colors and trigger combos before moves or time run out.',
 'Desktop: Click and drag or click two adjacent gems to swap. Mobile: Tap or swipe gems.',
 'public/assets/images/games/gem-match.webp', 'games/gem-match/index.php', 1, 0, 4),

((SELECT id FROM categories WHERE slug = 'action'), 'Space Defender', 'space-defender',
 'Defend your ship and survive waves of incoming threats.',
 'Pilot your starfighter, dodge incoming projectiles, and destroy waves of enemy ships to earn points and survive as long as possible.',
 'Desktop: WASD or Arrow keys to move, Space to fire, P or Esc to pause. Mobile: On-screen joystick to move and the Fire button to shoot.',
 'public/assets/images/games/space-defender.webp', 'games/space-defender/index.php', 1, 0, 5),

((SELECT id FROM categories WHERE slug = 'quiz'), 'Brain Battle', 'brain-battle',
 'Answer timed questions and challenge your knowledge.',
 'Read each question carefully and pick the correct answer before the timer runs out. Faster and consecutive correct answers award bonus points.',
 'Desktop: Click an option or press keys 1-4. Mobile: Tap an answer option.',
 'public/assets/images/games/brain-battle.webp', 'games/brain-battle/index.php', 1, 0, 6),

-- Bomb Party is PUBLIC (bomb_party.enabled = true, controlled_test disabled)
-- with Indonesian and English dictionaries; seed data imported separately
-- from database/seeds/bomb-party/.
((SELECT id FROM categories WHERE slug = 'party'), 'Bomb Party', 'bomb-party',
 'Public multiplayer word game: build Indonesian or English words before the bomb goes off.',
 'Create or join a 6-digit room with 2-8 players and choose Indonesian or English. You can also join a waiting room from the available rooms list. On your turn, type one word in the room language containing the prompt letters before the bomb timer runs out. Invalid words do not stop the timer. Each player starts with 3 lives; the last player standing wins.',
 'Desktop: Type a word and press Enter. Mobile: Tap the input and use the on-screen keyboard.',
 'public/assets/images/games/bomb-party.webp', 'games/bomb-party/index.php', 1, 1, 7);
