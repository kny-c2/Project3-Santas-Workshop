-- seed.sql: starter data for Santa's Workshop (Silent Night)
-- Which theme shows at which level (the highest min_level at or below the player's level wins)
INSERT INTO theme_rules (min_level, theme_key) VALUES
  (1, 'snowfall'),
  (3, 'candlelight'),
  (4, 'starlight');

-- The 4 gifts a player can earn
INSERT INTO gifts (code, name, description) VALUES
  ('first_light',  'First Light',  'Finish your first puzzle'),
  ('steady_hands', 'Steady Hands', 'Finish a puzzle without hints, previews, or charms'),
  ('shining_star', 'Shining Star', 'Reach Level 3 on any board size'),
  ('big_night',    'Big Night',    'Finish an 8x8 or 10x10 puzzle');

-- Story: "The Lamplighter's Silent Night". Chapter 1 is open from the start;
-- each finished puzzle unlocks the next one
INSERT INTO story_chapters (chapter_no, title, body) VALUES
  (1, 'Christmas Eve',
   'Snow fell softly over the village of Hollowpine. Every lantern on Main Street had gone dark, and Wren, the young lamplighter, had only until midnight to light them again.'),
  (2, 'The First Lantern',
   'Wren lit the lantern by the old stone bridge. Its warm glow showed tiny footprints in the snow, leading toward the bakery.'),
  (3, 'The Bakery Window',
   'Inside the bakery, a kitten was curled up beside a tray of cooling gingerbread. Wren lit the lantern above the door, and the kitten followed her out into the snow.'),
  (4, 'The Frozen Pond',
   'Children had left their skates beside the frozen pond. As the next lantern flickered on, the moonlight turned the ice to silver.'),
  (5, 'The Bell Tower',
   'The climb to the bell tower was steep and slippery. From the top, Wren could see the lit lanterns shining like a string of stars across the village.'),
  (6, 'Silent Night',
   'At the stroke of midnight, Wren lit the final lantern in the village square. The bells rang once, the snow kept falling, and for one quiet moment the whole village glowed.');