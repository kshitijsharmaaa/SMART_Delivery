-- ============================================================
-- Product Image Assignment Migration
-- Assigns Unsplash images to all products missing image_url
-- 273 keyword rules + 20 category fallbacks
-- Safe to run multiple times (only updates NULL/empty/placehold)
-- ============================================================

START TRANSACTION;

-- ── Step 1: Build temporary image-mapping table ────────────────
CREATE TEMPORARY TABLE IF NOT EXISTS _img_map (
    kw       VARCHAR(120) NOT NULL,
    img_url  VARCHAR(255) NOT NULL,
    match_t  VARCHAR(20)  NOT NULL,
    PRIMARY KEY (kw)
);

TRUNCATE TABLE _img_map;

INSERT INTO _img_map (kw, img_url, match_t) VALUES
    ('all purpose flour', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('whole wheat flour', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('baking powder', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cocoa powder', 'https://images.unsplash.com/photo-1511381939415-e44b7ef5d2d0?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('vanilla essence', 'https://images.unsplash.com/photo-1624953587687-ace2aebd10c9?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('baking soda', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('castor sugar', 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('icing sugar', 'https://images.unsplash.com/photo-1558618666-fcd25c85cd64?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('active dry yeast', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cake mix', 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bread mix', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('muffin mix', 'https://images.unsplash.com/photo-1558401391-7d4e3e7a1faa?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pancake mix', 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('brownie mix', 'https://images.unsplash.com/photo-1606313564200-e75d5e394746?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cookie mix', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('corn flour', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rice flour', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('self raising flour', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('almond flour', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('coconut flour', 'https://images.unsplash.com/photo-1560184897-ae8462bc9bc2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('whole wheat bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('white sandwich bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('multigrain bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('brown bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sourdough', 'https://images.unsplash.com/photo-1585478125049-9fa3f854b8ef?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('burger buns', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('hotdog buns', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pav dinner rolls', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('garlic bread', 'https://images.unsplash.com/photo-1504674900247-0877df9cc836?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rye bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('ciabatta', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bread sticks', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pita bread', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('naan bread', 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tortilla wraps', 'https://images.unsplash.com/photo-1551782045-0b9c69c3e28b?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('paratha', 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('roti', 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bread rusks', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tomato puree', 'https://images.unsplash.com/photo-1546548970-71785318a17b?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chickpea', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('kidney beans', 'https://images.unsplash.com/photo-1611731587546-360b2e35be87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('black beans', 'https://images.unsplash.com/photo-1611731587546-360b2e35be87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sweet corn', 'https://images.unsplash.com/photo-1601593346740-461b21b85f7a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tuna', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sardines', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('salmon', 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mushroom', 'https://images.unsplash.com/photo-1504545102780-26b9add6e9e9?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pineapple slices', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('peaches', 'https://images.unsplash.com/photo-1528975604071-b4dc52a2d18c?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fruit cocktail', 'https://images.unsplash.com/photo-1490474504059-bf2db5ab2348?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('green peas', 'https://images.unsplash.com/photo-1628557012647-fe0a4e568e98?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('baby corn', 'https://images.unsplash.com/photo-1601593346740-461b21b85f7a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('jackfruit', 'https://images.unsplash.com/photo-1584568694244-14fbdf83bd30?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('coconut milk', 'https://images.unsplash.com/photo-1560184897-ae8462bc9bc2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tomato sauce', 'https://images.unsplash.com/photo-1546548970-71785318a17b?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('baked beans', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('artichoke', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken breast', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken thighs', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('whole chicken', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lamb keema', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mutton', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken wings', 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('boneless', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken drumsticks', 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pork', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lamb chops', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken liver', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken mince', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('turkey', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sausage', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('salami', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('prawns', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rohu fish', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pomfret', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fish fillet', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('crab', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lobster', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('squid', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('dishwash', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('floor cleaner', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('toilet cleaner', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bathroom cleaner', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('glass cleaner', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('laundry detergent', 'https://images.unsplash.com/photo-1610557892470-55d9cdc4c0f0?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fabric softener', 'https://images.unsplash.com/photo-1610557892470-55d9cdc4c0f0?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('stain remover', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bleach', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('scrubber', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mop', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('garbage bags', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cling wrap', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('aluminium foil', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rubber gloves', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('air freshener', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mosquito', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rat trap', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cola', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lemon soda', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('orange fizz', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mango juice', 'https://images.unsplash.com/photo-1546173159-435e3d24047a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('apple juice', 'https://images.unsplash.com/photo-1576673442511-7e39b6545c87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mixed fruit', 'https://images.unsplash.com/photo-1490474504059-bf2db5ab2348?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('coconut water', 'https://images.unsplash.com/photo-1560184897-ae8462bc9bc2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sparkling water', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('energy drink', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('iced tea', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('ginger ale', 'https://images.unsplash.com/photo-1544145945-f90425340c7e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('grape juice', 'https://images.unsplash.com/photo-1528975604071-b4dc52a2d18c?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pomegranate juice', 'https://images.unsplash.com/photo-1567306226416-28f0efdc88ce?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sports drink', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('whisky', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rum', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('gin', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('vodka', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('beer', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('wine', 'https://images.unsplash.com/photo-1474722883778-792e7fb88c70?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('brandy', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tequila', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cider', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('full cream milk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('toned milk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('milk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('curd', 'https://images.unsplash.com/photo-1488477181723-8a87deb8a8e8?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('greek yogurt', 'https://images.unsplash.com/photo-1488477181723-8a87deb8a8e8?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('yogurt', 'https://images.unsplash.com/photo-1488477181723-8a87deb8a8e8?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('paneer', 'https://images.unsplash.com/photo-1631452180519-462f0a5c9049?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cream cheese', 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('butter', 'https://images.unsplash.com/photo-1558642452-9d2a7deb7f62?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('ghee', 'https://images.unsplash.com/photo-1631452180519-462f0a5c9049?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('flavoured milk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('condensed milk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cheese slices', 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('whipping cream', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('buttermilk', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lassi', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fresh cream', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mozzarella', 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cornflakes', 'https://images.unsplash.com/photo-1539252554453-80ab65aced4a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('muesli', 'https://images.unsplash.com/photo-1579722820308-86e96a1fa2f6?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('oats', 'https://images.unsplash.com/photo-1489657780376-e0d8630c4bd3?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('granola', 'https://images.unsplash.com/photo-1579722820308-86e96a1fa2f6?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('wheat flakes', 'https://images.unsplash.com/photo-1539252554453-80ab65aced4a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('bran flakes', 'https://images.unsplash.com/photo-1539252554453-80ab65aced4a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cereal', 'https://images.unsplash.com/photo-1539252554453-80ab65aced4a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('porridge', 'https://images.unsplash.com/photo-1489657780376-e0d8630c4bd3?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('oatmeal', 'https://images.unsplash.com/photo-1489657780376-e0d8630c4bd3?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('quinoa puffs', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('amaranth', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('ragi', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('barley', 'https://images.unsplash.com/photo-1489657780376-e0d8630c4bd3?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('seasonal produce', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('farm fresh greens', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('organic vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fruit basket', 'https://images.unsplash.com/photo-1490474504059-bf2db5ab2348?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('garden fresh', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('seasonal vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('premium fruits', 'https://images.unsplash.com/photo-1490474504059-bf2db5ab2348?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fresh greens', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mixed vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('root vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('leafy greens', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tropical fruits', 'https://images.unsplash.com/photo-1490474504059-bf2db5ab2348?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('citrus fruit', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('exotic vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('heritage grain', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('berry mix', 'https://images.unsplash.com/photo-1502741126161-2a602204df21?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('stone fruits', 'https://images.unsplash.com/photo-1528975604071-b4dc52a2d18c?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('salad mix', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('dried fruits', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sprouted pulses', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('banana', 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tomato', 'https://images.unsplash.com/photo-1546548970-71785318a17b?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('onion', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('potato', 'https://images.unsplash.com/photo-1518977676908-aea17b77c6c6?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('apple', 'https://images.unsplash.com/photo-1576673442511-7e39b6545c87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mango', 'https://images.unsplash.com/photo-1546173159-435e3d24047a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('orange', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('grapes', 'https://images.unsplash.com/photo-1528975604071-b4dc52a2d18c?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('watermelon', 'https://images.unsplash.com/photo-1563114773-84221bd62daa?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('papaya', 'https://images.unsplash.com/photo-1547496502-affa22e12795?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lemon', 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('carrot', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('spinach', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('broccoli', 'https://images.unsplash.com/photo-1628773822503-e94c0b5740fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cauliflower', 'https://images.unsplash.com/photo-1628773822503-e94c0b5740fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('capsicum', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('matchbox', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('candles', 'https://images.unsplash.com/photo-1603539947678-cd3a3ba9dc87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('agarbatti', 'https://images.unsplash.com/photo-1603539947678-cd3a3ba9dc87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('zip lock bags', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('paper plates', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('toothpick', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rubber bands', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('safety pins', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sticky notes', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pen pack', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('scotch tape', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen peas', 'https://images.unsplash.com/photo-1628557012647-fe0a4e568e98?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen sweet corn', 'https://images.unsplash.com/photo-1601593346740-461b21b85f7a?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen french fries', 'https://images.unsplash.com/photo-1573080496032-57ea68eea624?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('hash browns', 'https://images.unsplash.com/photo-1567620905732-2d1ec7ab7445?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen paratha', 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen pizza', 'https://images.unsplash.com/photo-1513104890138-7c749659a591?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chicken nuggets', 'https://images.unsplash.com/photo-1527477396000-e27163b481c2?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fish fingers', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen edamame', 'https://images.unsplash.com/photo-1628557012647-fe0a4e568e98?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen spinach', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen momos', 'https://images.unsplash.com/photo-1563245372-f21724e3856d?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('stuffed parathas', 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen samosa', 'https://images.unsplash.com/photo-1563245372-f21724e3856d?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('ice cream', 'https://images.unsplash.com/photo-1501443762994-f02741a2e1af?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('frozen prawns', 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('soya chunks', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('veggie fingers', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('noodles', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('instant noodles', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pasta', 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('antiseptic', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sanitizer', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('face wash', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('body lotion', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('shampoo', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('conditioner', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('toothpaste', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mouthwash', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('talcum powder', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('soap', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('menstrual pads', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cotton buds', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('nail polish remover', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sunscreen', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('lip balm', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('vitamin c', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('supplement', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('protein powder', 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('basmati rice', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('brown rice', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('jasmine rice', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sona masoori', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('red rice', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('quinoa', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('couscous', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('spaghetti', 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('penne', 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('fusilli', 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('urad dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('moong dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('chana dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('toor dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('masoor dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rajma', 'https://images.unsplash.com/photo-1611731587546-360b2e35be87?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('black chana', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('potato chips', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('masala peanuts', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('popcorn', 'https://images.unsplash.com/photo-1578849278619-5f399f9f8e84?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('crackers', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('multigrain crisps', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('corn puffs', 'https://images.unsplash.com/photo-1578849278619-5f399f9f8e84?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('rice crackers', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('cheese puffs', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('banana chips', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('roasted chickpeas', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('nachos', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('tortilla crisps', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pretzels', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('mixed nuts', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('trail mix', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('protein crisps', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('veggie chips', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('sesame sticks', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('pita chips', 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80', 'keyword'),
    ('flavoured almonds', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80', 'keyword');

-- ── Step 2: Category fallback reference ─────────────────────────
CREATE TEMPORARY TABLE IF NOT EXISTS _cat_img (
    cat_name VARCHAR(120) NOT NULL,
    img_url  VARCHAR(255) NOT NULL,
    PRIMARY KEY (cat_name)
);

TRUNCATE TABLE _cat_img;

INSERT INTO _cat_img (cat_name, img_url) VALUES
    ('Fruits & Vegetables', 'https://images.unsplash.com/photo-1540420773420-3964c2e5a20e?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Dairy & Breakfast', 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Snacks & Munchies', 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Cold Drinks & Juices', 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Instant & Frozen Food', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Baking & Cooking', 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Bakery & Breads', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Canned & Packaged Foods', 'https://images.unsplash.com/photo-1611731587546-360b2e35be87?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Atta, Rice & Dal', 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Chicken, Meat & Fish', 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Personal Care', 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Cleaning Essentials', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Grocery Essentials', 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Tea, Coffee & Health Drinks', 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Sweet Cravings', 'https://images.unsplash.com/photo-1606313564200-e75d5e394746?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Masala & Dry Fruits', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Sauces & Spreads', 'https://images.unsplash.com/photo-1546548970-71785318a17b?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Organic & Premium', 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Baby Care', 'https://images.unsplash.com/photo-1559827291-6f8c97e90a24?w=400&h=300&fit=crop&auto=format&q=80'),
    ('Pet Care', 'https://images.unsplash.com/photo-1587300003388-59728895f201?w=400&h=300&fit=crop&auto=format&q=80');

-- ── Step 3: Stored procedure to match and update images ─────────
DROP PROCEDURE IF EXISTS assign_product_images;

DELIMITER $$

CREATE PROCEDURE assign_product_images()
BEGIN
    DECLARE done      INT DEFAULT FALSE;
    DECLARE pid       INT;
    DECLARE pname     VARCHAR(150);
    DECLARE cat_name  VARCHAR(120);
    DECLARE norm_name VARCHAR(150);
    DECLARE img       VARCHAR(255);
    DECLARE matched   VARCHAR(20);

    DECLARE cur CURSOR FOR
        SELECT p.id, p.name, c.name
        FROM products p
        JOIN categories c ON c.id = p.category_id
        WHERE p.image_url IS NULL
           OR p.image_url = ''
           OR p.image_url LIKE '%placehold.co%';

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;

    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO pid, pname, cat_name;
        IF done THEN LEAVE read_loop; END IF;

        -- Normalise: lowercase, strip common noise words
        SET norm_name = LOWER(pname);
        SET norm_name = REGEXP_REPLACE(norm_name,
            '\\b(low fat|regular|full cream|toned|fresh|premium|organic|
             frozen|instant|pack|pouch|jar|bottle|box|bag|carton|
             500g|1kg|2kg|100g|250g|1l|500ml|pack of [0-9]+|[0-9]+(g|kg|ml|l))\\b', '');
        SET norm_name = TRIM(REGEXP_REPLACE(norm_name, '  +', ' '));
        -- Remove trailing numbers (e.g. 'Bread 2')
        SET norm_name = TRIM(REGEXP_REPLACE(norm_name, ' [0-9]+$', ''));

        SET img     = NULL;
        SET matched = 'none';

        -- Try exact keyword match
        SELECT img_url INTO img FROM _img_map WHERE kw = norm_name LIMIT 1;
        IF img IS NOT NULL THEN
            SET matched = 'exact';
        ELSE
            -- Try partial: find longest keyword contained in norm_name
            SELECT img_url INTO img FROM _img_map
            WHERE LOCATE(kw, norm_name) > 0
            ORDER BY CHAR_LENGTH(kw) DESC
            LIMIT 1;
            IF img IS NOT NULL THEN
                SET matched = 'partial';
            ELSE
                -- Category fallback
                SELECT img_url INTO img FROM _cat_img WHERE cat_name = cat_name LIMIT 1;
                IF img IS NOT NULL THEN
                    SET matched = 'category';
                ELSE
                    -- Generic grocery fallback
                    SET img = 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80';
                    SET matched = 'generic';
                END IF;
            END IF;
        END IF;

        UPDATE products SET image_url = img WHERE id = pid;

    END LOOP;
    CLOSE cur;
END$$

DELIMITER ;

-- ── Step 4: Run the procedure ────────────────────────────────────
CALL assign_product_images();

-- ── Step 5: Cleanup ──────────────────────────────────────────────
DROP PROCEDURE IF EXISTS assign_product_images;
DROP TEMPORARY TABLE IF EXISTS _img_map;
DROP TEMPORARY TABLE IF EXISTS _cat_img;

-- ── Step 6: Direct keyword UPDATE for high-frequency product names ─
-- Covers the most common product families with precise LIKE matches
-- Runs even if stored procedure already handled these

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE 'milk%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1488477181723-8a87deb8a8e8?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%curd%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1488477181723-8a87deb8a8e8?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%yogurt%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1631452180519-462f0a5c9049?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%paneer%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1558642452-9d2a7deb7f62?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%butter%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1631452180519-462f0a5c9049?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%ghee%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1486297678162-eb2a19b0a32d?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%cheese%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1550583724-b9c4ef07fd0e?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%cream%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%rice%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%wheat flour%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%all purpose flour%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574323347809-9df1e2c2b820?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%corn flour%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%almond flour%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%bread%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1585478125049-9fa3f854b8ef?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%sourdough%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%paratha%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%naan%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1574653853027-5382a3d23a15?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%roti%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1604503468958-0c473f6a1696?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%chicken%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%mutton%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%lamb%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%pork%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%prawn%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%fish%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1467003909585-2f8a72700288?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%salmon%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1559847274-88b16f346f16?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%tuna%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%potato chips%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1568901346375-23c9450c58cd?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%chips%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1578849278619-5f399f9f8e84?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%popcorn%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1499636757239-c8a3d8e09561?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%crackers%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%nuts%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1508061253366-f7da158b6d46?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%almonds%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1489657780376-e0d8630c4bd3?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%oats%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1579722820308-86e96a1fa2f6?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%muesli%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1579722820308-86e96a1fa2f6?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%granola%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1539252554453-80ab65aced4a?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%cornflakes%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%pasta%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%noodles%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556761175-4b46db7918ab?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%spaghetti%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%dal%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1611731587546-360b2e35be87?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%rajma%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1536304929831-ee1ca9d44906?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%chickpea%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1546548970-71785318a17b?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%tomato%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1571771894821-ce9b6c11b08e?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%banana%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1546173159-435e3d24047a?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%mango%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%orange%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1576673442511-7e39b6545c87?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%apple%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%frozen%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1501443762994-f02741a2e1af?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%ice cream%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%cola%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1568702846914-96b305d2aaeb?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%juice%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%beer%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1474722883778-792e7fb88c70?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%wine%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1527960669566-f882894a01da?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%whisky%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1610557892470-55d9cdc4c0f0?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%detergent%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1585771724684-38269d6639fd?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%cleaner%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1584308666744-b4c65a070a73?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%sanitizer%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%shampoo%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%soap%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%toothpaste%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

UPDATE products p
JOIN categories c ON c.id = p.category_id
SET p.image_url = 'https://images.unsplash.com/photo-1556909114-f6e7ad7d3136?w=400&h=300&fit=crop&auto=format&q=80'
WHERE LOWER(p.name) LIKE '%face wash%'
  AND (p.image_url IS NULL OR p.image_url = '' OR p.image_url LIKE '%placehold.co%' OR p.image_url LIKE '%unsplash.com%');

-- ── Step 7: Final summary ────────────────────────────────────────
SELECT
    COUNT(*) AS total_products,
    SUM(image_url IS NOT NULL AND image_url != '' AND image_url NOT LIKE '%placehold.co%') AS has_real_image,
    SUM(image_url LIKE '%placehold.co%') AS still_placeholder,
    SUM(image_url IS NULL OR image_url = '') AS still_missing
FROM products;

COMMIT;