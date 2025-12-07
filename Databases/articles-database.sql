-- Create users table


-- Create categories table for articles
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL,
    slug VARCHAR(50) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create articles table
CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    excerpt TEXT NOT NULL,
    content LONGTEXT NOT NULL,
    image VARCHAR(255) NOT NULL,
    category_id INT NOT NULL,
    author_id INT NOT NULL,
    views INT DEFAULT 0,
    read_time INT DEFAULT 5,
    status ENUM('draft', 'published') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (author_id) REFERENCES users(id)
);

-- Insert default admin user
INSERT INTO users (name, email, password, is_admin) 
VALUES ('Admin', 'admin@mediassist.com', '$2y$10$8tPjdlv.K4A/zRs.uKK.9.Ug8RQxd4a/CnYo3pGzOXoNJUYxPNGGe', TRUE);
-- Default password is 'admin123'

-- Insert default categories
INSERT INTO categories (name, slug) VALUES 
('Allergies', 'allergies'),
('Cardiology', 'cardiology'),
('Mental Health', 'mental-health'),
('Nutrition', 'nutrition'),
('Pediatrics', 'pediatrics'),
('Fitness', 'fitness'),
('Women\'s Health', 'womens-health'),
('Men\'s Health', 'mens-health'),
('Dermatology', 'dermatology'),
('Diabetes', 'diabetes');

-- Insert sample articles
INSERT INTO articles (title, excerpt, content, image, category_id, author_id, read_time, status) VALUES
(
    'Understanding Seasonal Allergies: Causes and Treatments',
    'Learn about the common triggers for seasonal allergies and discover effective strategies to manage symptoms.',
    '<p>Seasonal allergies, also known as allergic rhinitis or hay fever, affect millions of people worldwide. They occur when your immune system overreacts to certain substances in the environment, such as pollen, that are typically harmless.</p>
    <h2>Common Triggers for Seasonal Allergies</h2>
    <p>Seasonal allergies are typically triggered by airborne substances that are present only during certain times of the year:</p>
    <ul>
        <li><strong>Spring:</strong> Tree pollen (oak, elm, birch, cedar, hickory, walnut, and poplar)</li>
        <li><strong>Summer:</strong> Grass pollen (Bermuda, timothy, sweet vernal, orchard, and Johnson grass)</li>
        <li><strong>Fall:</strong> Weed pollen (ragweed, sagebrush, pigweed, tumbleweed, and cockleweed)</li>
        <li><strong>Year-round:</strong> Mold spores, dust mites, and pet dander</li>
    </ul>
    <h2>Symptoms of Seasonal Allergies</h2>
    <p>Common symptoms include:</p>
    <ul>
        <li>Sneezing</li>
        <li>Runny or stuffy nose</li>
        <li>Watery, itchy, or red eyes</li>
        <li>Itchy throat or ears</li>
        <li>Postnasal drip</li>
        <li>Fatigue</li>
        <li>Headaches</li>
    </ul>
    <h2>Effective Treatment Strategies</h2>
    <h3>Medications</h3>
    <p>Several types of medications can help relieve allergy symptoms:</p>
    <ul>
        <li><strong>Antihistamines:</strong> These medications block histamine, a chemical released by your immune system during an allergic reaction. Examples include cetirizine (Zyrtec), fexofenadine (Allegra), and loratadine (Claritin).</li>
        <li><strong>Decongestants:</strong> These help reduce nasal congestion by shrinking swollen nasal tissues. Examples include pseudoephedrine (Sudafed) and phenylephrine.</li>
        <li><strong>Nasal corticosteroids:</strong> These anti-inflammatory sprays help prevent and treat nasal inflammation and congestion. Examples include fluticasone (Flonase) and mometasone (Nasonex).</li>
        <li><strong>Leukotriene modifiers:</strong> These oral medications block the action of certain immune system chemicals. Montelukast (Singulair) is a commonly prescribed leukotriene modifier.</li>
    </ul>
    <h3>Natural Remedies</h3>
    <p>Some people find relief with natural approaches:</p>
    <ul>
        <li><strong>Saline nasal irrigation:</strong> Using a neti pot or other device to flush your nasal passages with saline solution can help remove allergens and thin mucus.</li>
        <li><strong>Butterbur:</strong> Some studies suggest that butterbur extract can be as effective as antihistamines for allergy symptoms.</li>
        <li><strong>Quercetin:</strong> This natural plant compound may act as an antihistamine and anti-inflammatory.</li>
        <li><strong>Local honey:</strong> While scientific evidence is limited, some people believe consuming local honey helps build immunity to local pollen.</li>
    </ul>
    <h3>Lifestyle Changes</h3>
    <p>Making certain changes to your daily routine can significantly reduce exposure to allergens:</p>
    <ul>
        <li>Keep windows closed during high pollen seasons</li>
        <li>Use air purifiers with HEPA filters</li>
        <li>Change clothes and shower after spending time outdoors</li>
        <li>Vacuum regularly with a HEPA filter vacuum</li>
        <li>Check pollen counts and limit outdoor activities when counts are high</li>
        <li>Wear sunglasses and a hat outdoors to keep pollen out of your eyes and hair</li>
    </ul>
    <h2>When to See a Doctor</h2>
    <p>Consult a healthcare provider if:</p>
    <ul>
        <li>Over-the-counter medications don\'t provide relief</li>
        <li>Allergies interfere with your daily activities or sleep</li>
        <li>You have another condition that can worsen with allergies, such as asthma</li>
    </ul>
    <p>Your doctor may recommend allergy testing to identify specific triggers and might suggest immunotherapy (allergy shots) for long-term relief.</p>
    <h2>Conclusion</h2>
    <p>While seasonal allergies can\'t be cured, understanding your triggers and having a management plan can significantly improve your quality of life during allergy season. By combining medication, natural remedies, and lifestyle changes, most people can find effective relief from seasonal allergy symptoms.</p>',
    'Seasonal Allergies.webp',
    1,
    1,
    5,
    'published'
),
(
    '10 Simple Habits for Better Heart Health',
    'Cardiologists recommend these easy-to-implement daily habits that can significantly improve your heart health.',
    '<p>Heart disease remains the leading cause of death worldwide, but many cases are preventable through lifestyle changes. Incorporating these ten simple habits into your daily routine can significantly reduce your risk of heart disease and improve your overall cardiovascular health.</p>
    <h2>1. Move More Throughout the Day</h2>
    <p>The American Heart Association recommends at least 150 minutes of moderate-intensity aerobic activity or 75 minutes of vigorous activity per week. But even small amounts of movement matter:</p>
    <ul>
        <li>Take the stairs instead of the elevator</li>
        <li>Park farther from entrances</li>
        <li>Have walking meetings</li>
        <li>Set a timer to stand and stretch every hour</li>
    </ul>
    <p>Research shows that breaking up prolonged sitting with even short bursts of activity can improve heart health markers.</p>
    <h2>2. Prioritize Quality Sleep</h2>
    <p>Poor sleep is linked to increased risk of heart disease, high blood pressure, and stroke. Adults should aim for 7-9 hours of quality sleep per night. To improve sleep:</p>
    <ul>
        <li>Maintain a consistent sleep schedule</li>
        <li>Create a relaxing bedtime routine</li>
        <li>Keep your bedroom cool, dark, and quiet</li>
        <li>Limit screen time before bed</li>
        <li>Avoid caffeine and alcohol close to bedtime</li>
    </ul>
    <h2>3. Manage Stress Effectively</h2>
    <p>Chronic stress contributes to inflammation and high blood pressure, both risk factors for heart disease. Effective stress management techniques include:</p>
    <ul>
        <li>Deep breathing exercises</li>
        <li>Meditation or mindfulness practice</li>
        <li>Regular physical activity</li>
        <li>Spending time in nature</li>
        <li>Connecting with loved ones</li>
        <li>Engaging in hobbies you enjoy</li>
    </ul>
    <p>Even just 5-10 minutes of daily stress reduction can make a difference.</p>
    <h2>4. Eat a Heart-Healthy Diet</h2>
    <p>The Mediterranean and DASH diets are consistently recommended for heart health. Key principles include:</p>
    <ul>
        <li>Emphasize fruits, vegetables, whole grains, and legumes</li>
        <li>Choose lean proteins like fish, poultry, and plant-based options</li>
        <li>Include healthy fats from olive oil, avocados, nuts, and seeds</li>
        <li>Limit processed foods, added sugars, and excessive salt</li>
        <li>Moderate alcohol consumption</li>
    </ul>
    <p>Small dietary changes can have a big impact—try adding one extra serving of vegetables daily or replacing refined grains with whole grains.</p>
    <h2>5. Stay Hydrated</h2>
    <p>Proper hydration helps your heart pump blood more efficiently. Dehydration can strain your heart and increase the risk of blood clots. While individual needs vary, a general guideline is:</p>
    <ul>
        <li>Women: About 11.5 cups (2.7 liters) of fluids daily</li>
        <li>Men: About 15.5 cups (3.7 liters) of fluids daily</li>
    </ul>
    <p>Water is the best choice, but herbal teas and water-rich foods like fruits and vegetables also contribute to hydration.</p>
    <h2>6. Maintain Dental Health</h2>
    <p>Research has established a connection between gum disease and heart disease. Bacteria from infected gums can enter the bloodstream and contribute to inflammation and arterial plaque. Protect your heart by:</p>
    <ul>
        <li>Brushing twice daily</li>
        <li>Flossing daily</li>
        <li>Having regular dental check-ups</li>
    </ul>
    <h2>7. Cultivate Strong Social Connections</h2>
    <p>Social isolation and loneliness are associated with increased risk of heart disease. People with strong social support tend to have better heart health outcomes. To strengthen your social connections:</p>
    <ul>
        <li>Schedule regular time with friends and family</li>
        <li>Join clubs or groups aligned with your interests</li>
        <li>Volunteer in your community</li>
        <li>Consider pet ownership</li>
    </ul>
    <h2>8. Practice Portion Control</h2>
    <p>Maintaining a healthy weight is crucial for heart health. Portion control helps prevent overeating without requiring strict dieting:</p>
    <ul>
        <li>Use smaller plates and bowls</li>
        <li>Fill half your plate with vegetables</li>
        <li>Eat slowly and mindfully</li>
        <li>Check hunger levels before second helpings</li>
    </ul>
    <h2>9. Limit Sedentary Screen Time</h2>
    <p>Excessive screen time is associated with increased cardiovascular risk, partly due to prolonged sitting and partly due to disrupted sleep patterns. Try these strategies:</p>
    <ul>
        <li>Set screen time limits</li>
        <li>Take regular breaks during screen use</li>
        <li>Avoid screens at least one hour before bedtime</li>
        <li>Consider standing or walking while watching shows</li>
    </ul>
    <h2>10. Know Your Numbers</h2>
    <p>Regular health check-ups allow you to monitor key indicators of heart health:</p>
    <ul>
        <li>Blood pressure (ideal: less than 120/80 mm Hg)</li>
        <li>Cholesterol levels (ideal LDL: less than 100 mg/dL)</li>
        <li>Blood sugar (fasting blood glucose: less than 100 mg/dL)</li>
        <li>Body Mass Index (healthy range: 18.5 to 24.9)</li>
        <li>Waist circumference (risk increases at >35 inches for women and >40 inches for men)</li>
    </ul>
    <p>Understanding your personal risk factors allows for targeted prevention strategies.</p>
    <h2>Conclusion</h2>
    <p>Heart health doesn\'t require radical lifestyle overhauls. By incorporating these ten simple habits gradually, you can significantly improve your cardiovascular health and reduce your risk of heart disease. Remember that consistency matters more than perfection—small, sustainable changes lead to long-term heart health benefits.</p>',
    'heart.jpg',
    2,
    1,
    7,
    'published'
),
(
    'The Science of Stress: Understanding and Managing It',
    'Explore the physiological effects of stress on your body and mind, and learn evidence-based techniques to manage it.',
    '<p>Stress is a natural physiological response that has evolved to help us deal with threats. However, in our modern world, chronic stress has become a common experience with serious implications for our health. Understanding the science behind stress can help us develop more effective strategies to manage it.</p>
    <h2>The Physiology of Stress</h2>
    <p>When we encounter a stressor, our body activates the "fight-or-flight" response through two main systems:</p>
    <h3>The Sympathetic Nervous System</h3>
    <p>This system triggers immediate responses:</p>
    <ul>
        <li>Increased heart rate and blood pressure</li>
        <li>Faster breathing</li>
        <li>Dilated pupils</li>
        <li>Increased muscle tension</li>
        <li>Decreased digestive activity</li>
    </ul>
    <h3>The HPA Axis</h3>
    <p>This system involves the hypothalamus, pituitary gland, and adrenal glands, which work together to release stress hormones:</p>
    <ul>
        <li><strong>Cortisol:</strong> Increases blood sugar, enhances brain\'s use of glucose, and regulates metabolism</li>
        <li><strong>Adrenaline:</strong> Increases heart rate, elevates blood pressure, and boosts energy</li>
        <li><strong>Noradrenaline:</strong> Similar to adrenaline but with more effects on blood pressure</li>
    </ul>
    <p>These physiological changes are beneficial in true emergencies but can be harmful when chronically activated.</p>
    <h2>Types of Stress</h2>
    <p>Not all stress is created equal. Scientists distinguish between different types:</p>
    <h3>Acute Stress</h3>
    <p>Short-term stress that resolves quickly. Examples include:</p>
    <ul>
        <li>Public speaking</li>
        <li>Meeting a deadline</li>
        <li>Narrowly avoiding an accident</li>
    </ul>
    <p>Acute stress can actually be beneficial, improving focus and performance—a phenomenon known as "eustress."</p>
    <h3>Chronic Stress</h3>
    <p>Long-term stress that persists over extended periods. Sources include:</p>
    <ul>
        <li>Financial difficulties</li>
        <li>Unhappy relationships</li>
        <li>Demanding jobs with little control</li>
        <li>Ongoing health problems</li>
    </ul>
    <p>Chronic stress is particularly damaging to health, as the body never fully returns to a relaxed state.</p>
    <h2>The Impact of Chronic Stress</h2>
    <h3>Physical Health Effects</h3>
    <p>Research has linked chronic stress to numerous health problems:</p>
    <ul>
        <li><strong>Cardiovascular system:</strong> Increased risk of hypertension, heart attacks, and strokes</li>
        <li><strong>Immune system:</strong> Suppressed immune function, increased susceptibility to infections</li>
        <li><strong>Digestive system:</strong> Irritable bowel syndrome, acid reflux, and other gastrointestinal issues</li>
        <li><strong>Endocrine system:</strong> Disrupted hormone balance, potential weight gain</li>
        <li><strong>Musculoskeletal system:</strong> Tension headaches, muscle pain, and temporomandibular joint (TMJ) disorders</li>
    </ul>
    <h3>Mental Health Effects</h3>
    <p>Chronic stress also takes a toll on mental health:</p>
    <ul>
        <li>Increased risk of anxiety disorders</li>
        <li>Higher vulnerability to depression</li>
        <li>Impaired cognitive function, including memory and decision-making</li>
        <li>Sleep disturbances</li>
        <li>Increased irritability and mood swings</li>
    </ul>
    <h2>Evidence-Based Stress Management Techniques</h2>
    <p>Fortunately, research has identified several effective approaches to managing stress:</p>
    <h3>1. Physical Activity</h3>
    <p>Exercise is one of the most effective stress reducers:</p>
    <ul>
        <li>Reduces levels of stress hormones</li>
        <li>Increases production of endorphins (natural mood elevators)</li>
        <li>Improves sleep quality</li>
        <li>Boosts self-confidence and provides a sense of mastery</li>
    </ul>
    <p>Even 20-30 minutes of moderate activity daily can significantly reduce stress levels.</p>
    <h3>2. Mindfulness and Meditation</h3>
    <p>These practices have strong scientific support for stress reduction:</p>
    <ul>
        <li>Activates the parasympathetic nervous system (the "rest and digest" response)</li>
        <li>Reduces cortisol levels</li>
        <li>Decreases amygdala reactivity (the brain\'s alarm system)</li>
        <li>Increases gray matter in brain regions associated with emotional regulation</li>
    </ul>
    <p>Research suggests that even brief daily practice (5-10 minutes) can be beneficial.</p>
    <h3>3. Social Connection</h3>
    <p>Human connection is a powerful buffer against stress:</p>
    <ul>
        <li>Triggers release of oxytocin, which counteracts stress hormones</li>
        <li>Provides emotional support and different perspectives</li>
        <li>Creates a sense of belonging and security</li>
    </ul>
    <p>Quality of relationships matters more than quantity.</p>
    <h3>4. Cognitive Behavioral Techniques</h3>
    <p>These approaches address stress-inducing thought patterns:</p>
    <ul>
        <li><strong>Cognitive restructuring:</strong> Identifying and challenging distorted thoughts</li>
        <li><strong>Problem-solving:</strong> Breaking down stressors into manageable parts</li>
        <li><strong>Time management:</strong> Prioritizing tasks and setting boundaries</li>
        <li><strong>Relaxation training:</strong> Progressive muscle relaxation, deep breathing, and guided imagery</li>
    </ul>
    <h3>5. Sleep Hygiene</h3>
    <p>Quality sleep and stress management are closely linked:</p>
    <ul>
        <li>Maintain consistent sleep-wake times</li>
        <li>Create a restful environment (cool, dark, quiet)</li>
        <li>Limit screen time before bed</li>
        <li>Avoid caffeine and alcohol close to bedtime</li>
    </ul>
    <h3>6. Nutrition</h3>
    <p>Diet affects our stress response:</p>
    <ul>
        <li>Limit caffeine, which can exacerbate anxiety</li>
        <li>Reduce refined sugars, which can cause energy crashes</li>
        <li>Increase omega-3 fatty acids (found in fish, walnuts, flaxseeds)</li>
        <li>Ensure adequate magnesium intake (dark chocolate, avocados, nuts)</li>
        <li>Stay hydrated</li>
    </ul>
    <h2>Personalized Stress Management</h2>
    <p>The most effective approach to stress management is personalized. Consider these factors when developing your strategy:</p>
    <ul>
        <li><strong>Stress triggers:</strong> Identify your specific stressors</li>
        <li><strong>Personal preferences:</strong> Choose techniques you enjoy and will actually practice</li>
        <li><strong>Time constraints:</strong> Start with brief practices that fit into your schedule</li>
        <li><strong>Physical limitations:</strong> Adapt techniques to accommodate any health concerns</li>
    </ul>
    <p>Remember that stress management is a skill that improves with practice. Start small, be consistent, and adjust your approach as needed.</p>
    <h2>When to Seek Professional Help</h2>
    <p>While self-management techniques are effective for many people, professional help is appropriate when:</p>
    <ul>
        <li>Stress significantly interferes with daily functioning</li>
        <li>You experience panic attacks or persistent anxiety</li>
        <li>Stress leads to depression or thoughts of self-harm</li>
        <li>You use substances to cope with stress</li>
        <li>Physical symptoms worsen or don\'t improve</li>
    </ul>
    <p>Options include therapy (particularly cognitive-behavioral therapy), stress management programs, and in some cases, medication.</p>
    <h2>Conclusion</h2>
    <p>Understanding the science of stress helps us recognize its effects and respond more effectively. By implementing evidence-based stress management techniques and developing a personalized approach, we can reduce the impact of stress on our physical and mental health. Remember that managing stress is not about eliminating it entirely—some stress is inevitable and even beneficial. The goal is to build resilience and develop healthy responses to life\'s challenges.</p>',
    'Mental Wellness.png',
    3,
    1,
    6,
    'published'
);

-- Create directory structure
-- Note: This would be done manually or via PHP script, not in SQL
