/* Hindi for the customer site. Translates text as it appears on screen (labels, bill lines, rules, server messages).
   Turn it on with MYHI.set("hi"), off with MYHI.set("en"). English text is kept, so switching back is exact.
   To add or fix a phrase, edit the lists below. Longer phrases are matched before shorter ones. */
(function(){
"use strict";
// Patterns with numbers. $1 is the number.
const RX=[
 [/(\d+) km x /g,"$1 किमी x "],
 [/Driver allowance, (\d+) day\(s\) x /g,"ड्राइवर भत्ता, $1 दिन x "],
 [/Driver food allowance, (\d+) day\(s\) x /g,"ड्राइवर खाना भत्ता, $1 दिन x "],
 [/Night halt, (\d+) night\(s\) x /g,"रात का ठहराव, $1 रात x "],
 [/(\d+) extra hour\(s\) x /g,"$1 अतिरिक्त घंटे x "],
 [/(\d+) extra km x /g,"$1 अतिरिक्त किमी x "],
 [/(\d+) day\(s\) x /g,"$1 दिन x "],
 [/(\d+) hour\(s\) x /g,"$1 घंटे x "],
 [/\((\d+) km included\)/g,"($1 किमी शामिल)"],
 [/\(minimum (\d+) km per day\)/g,"(न्यूनतम $1 किमी प्रति दिन)"],
 [/\(minimum fare for (\d+) km\)/g,"($1 किमी का न्यूनतम किराया)"],
 [/min (\d+) km\/day on round trips/g,"राउंड ट्रिप में न्यूनतम $1 किमी/दिन"],
 [/(\d+) km\/day free/g,"$1 किमी/दिन मुफ़्त"],
 [/(\d+) km per day are free\. Extra km: /g,"$1 किमी प्रति दिन मुफ़्त हैं। अतिरिक्त किमी: "],
 [/Waiting (\d+) min x /g,"प्रतीक्षा $1 मिनट x "],
 [/Waiting: (₹[\d,]+) per hour/g,"प्रतीक्षा: $1 प्रति घंटा"],
 [/(₹[\d,]+) refundable deposit/g,"$1 वापसी योग्य जमा"],
 [/(\d+) seat\(s\) left/g,"$1 सीटें बाकी"],
 [/(\d+) seat\(s\) x (₹[\d,]+)\. Fixed price, no distance billing\. Pay by UPI or cash after the agency confirms\./g,"$1 सीट x $2। तय कीमत, दूरी से बिल नहीं। एजेंसी की पुष्टि के बाद UPI या नकद से भुगतान करें।"],
 [/Reserve (\d+) seat\(s\)/g,"$1 सीट आरक्षित करें"],
 [/(\d+) seats\b/g,"$1 सीटें"],
 [/(\d+) seat\(s\) · /g,"$1 सीट · "],
 [/Cancel free until (\d+) hours before the trip\. After that, (\d+)% \(up to (₹[\d,]+)\)\./g,"यात्रा से $1 घंटे पहले तक रद्द करना मुफ़्त है। उसके बाद $2% (अधिकतम $3)।"],
 [/Free until (\d+) hours before pickup\. After that a fee of (\d+)% \(up to (₹[\d,]+)\) can apply\./g,"पिकअप से $1 घंटे पहले तक मुफ़्त। उसके बाद $2% (अधिकतम $3) शुल्क लग सकता है।"],
 [/The final bill is (₹[\d,]+) more than the estimate because the real distance, nights or extras were different\./g,"फ़ाइनल बिल अनुमान से $1 ज़्यादा है, क्योंकि असली दूरी, रातें या अतिरिक्त खर्च अलग थे।"],
 [/The final bill is (₹[\d,]+) less than the estimate because the real distance, nights or extras were different\./g,"फ़ाइनल बिल अनुमान से $1 कम है, क्योंकि असली दूरी, रातें या अतिरिक्त खर्च अलग थे।"],
 [/You paid more than the final bill\. The agency owes you (₹[\d,]+) back\./g,"आपने फ़ाइनल बिल से ज़्यादा दिया है। एजेंसी को आपको $1 लौटाने हैं।"],
 [/Step (\d+) of (\d+): /g,"चरण $1/$2: "],
 [/Step (\d+) of (\d+)/g,"चरण $1/$2"],
 [/Pay (₹[\d,]+) with any UPI app/g,"$1 किसी भी UPI ऐप से भरें"],
 [/Pay (₹[\d,]+) by UPI/g,"$1 UPI से भरें"],
 [/Pay (₹[\d,]+)/g,"भुगतान $1"],
 [/Cancellation fee: /g,"रद्द करने का शुल्क: "],
 [/Estimate · ≈ /g,"अनुमान · ≈ "],
 [/Request booking · ≈ /g,"बुकिंग भेजें · ≈ "],
 [/Review and confirm · ≈ /g,"देखें और पक्का करें · ≈ "],
 [/Welcome, /g,"स्वागत है, "],
 [/Cancelled\. Fee /g,"रद्द हुई। शुल्क "],
 [/Trip #(\d+)/g,"यात्रा #$1"],
 [/Driver: /g,"ड्राइवर: "],
 [/Note: /g,"नोट: "],
 [/Other: /g,"अन्य: "],
 [/Service fee \((\d+)%\)/g,"सेवा शुल्क ($1%)"],
 [/(\d+) vehicles?\b/g,"$1 वाहन"],
 [/Open →/g,"खोलें →"],
 [/Map suggests about (\d+) km one way \((\d+) km both ways\)\. This is only a suggestion for your estimate\. /g,"नक्शा एक तरफ़ लगभग $1 किमी बताता है (आना-जाना $2 किमी)। यह आपके अनुमान के लिए सिर्फ़ एक सुझाव है। "],
 [/Map suggests about (\d+) km one way\. This is only a suggestion for your estimate\. /g,"नक्शा एक तरफ़ लगभग $1 किमी बताता है। यह आपके अनुमान के लिए सिर्फ़ एक सुझाव है। "],
 [/Proof photos \((\d+)\)/g,"सबूत की फ़ोटो ($1)"],
 [/Credit balance to pay to (.+): (₹[\d,]+)/g,"$1 को चुकाने का उधार बाकी: $2"],
 [/Advance with (.+): (₹[\d,]+)/g,"$1 के पास आपकी अग्रिम रकम: $2"],
 [/(\d+) min ago/g,"$1 मिनट पहले"],[/(\d+) h ago/g,"$1 घंटे पहले"],[/(\d+) d ago/g,"$1 दिन पहले"],[/ends in (\d+) min/g,"$1 मिनट में ख़त्म"],[/ends in (\d+) h/g,"$1 घंटे में ख़त्म"],[/ends in (\d+) d/g,"$1 दिन में ख़त्म"],[/(\d+) comments?/g,"$1 टिप्पणी"],[/(\d+) votes?/g,"$1 वोट"],[/(\d+) left/g,"$1 बाक़ी"],[/Yes, still there \((\d+)\)/g,"हाँ, अब भी है ($1)"],[/No, cleared \((\d+)\)/g,"नहीं, हट गया ($1)"],[/Member since /g,"सदस्य बने: "],[/Reviewed /g,"रिव्यू किया: "],
 [/Uploading… (\d+)%/g,"अपलोड हो रहा है… $1%"],[/This video is (\d+) MB\. The limit is (\d+) MB\. Try a shorter clip\./g,"यह वीडियो $1 MB का है। सीमा $2 MB है। छोटी क्लिप आज़माएँ।"],[/This video is (\d+) seconds\. The limit is 60 seconds\./g,"यह वीडियो $1 सेकंड का है। सीमा 60 सेकंड है।"],[/🎬 Add a video \(up to 60 seconds, (\d+) MB\)/g,"🎬 वीडियो जोड़ें (60 सेकंड तक, $1 MB)"],
 [/ x(\d[\d.]*)$/g," x$1"],
];
// Plain phrases.
const D={
"🎬 Add a video (up to 60 seconds, 40 MB)":"🎬 वीडियो जोड़ें (60 सेकंड तक, 40 MB)","Remove video":"वीडियो हटाएँ","Checking the video…":"वीडियो जाँच रहे हैं…","Video":"वीडियो",
"This video could not be read. Try an MP4 from your phone's gallery.":"यह वीडियो पढ़ा नहीं जा सका। फ़ोन की गैलरी से MP4 आज़माएँ।","The upload failed. Please try again.":"अपलोड नहीं हो सका। कृपया फिर कोशिश करें।",
"Also tell me on WhatsApp when someone messages me, replies to me or wants to connect (up to 6 a day). It never shows the text.":"जब कोई मुझे संदेश भेजे, जवाब दे या जुड़ना चाहे तो WhatsApp पर भी बताएँ (दिन में 6 तक)। इसमें संदेश का टेक्स्ट कभी नहीं दिखता।",
"Please use an MP4, MOV or WebM video.":"कृपया MP4, MOV या WebM वीडियो इस्तेमाल करें।","Daily video limit reached. Try again tomorrow.":"आज की वीडियो सीमा पूरी हो गई। कल फिर कोशिश करें।",
"Messages":"संदेश","✉️ Message":"✉️ संदेश भेजें","Message requests":"संदेश अनुरोध","No messages yet. Open someone's profile and tap Message.":"अभी कोई संदेश नहीं। किसी की प्रोफ़ाइल खोलकर \"संदेश भेजें\" दबाएँ।","Say hello 👋":"नमस्ते कहें 👋","Write a message…":"संदेश लिखें…","You: ":"आप: ","delete":"हटाएँ",
"People you are not connected with. Reply to accept, or report or block if it feels wrong.":"ऐसे लोग जिनसे आप जुड़े नहीं हैं। जवाब देकर स्वीकारें, या ठीक न लगे तो रिपोर्ट या ब्लॉक करें।","You are not connected yet. Until they reply you can send one message.":"आप अभी जुड़े नहीं हैं। जब तक वे जवाब न दें, आप एक ही संदेश भेज सकते हैं।",
"Your message request is waiting. You can send more after they reply, or send a connection request.":"आपका संदेश अनुरोध इंतज़ार में है। उनके जवाब के बाद और भेज सकते हैं, या कनेक्शन अनुरोध भेजें।","Messages are switched off on this site right now.":"इस साइट पर अभी संदेश बंद हैं।",
"For you":"आपके लिए","Following":"फ़ॉलो किए","Trending":"ट्रेंडिंग","Road alerts":"सड़क अलर्ट","Questions":"सवाल","Saved":"सेव किए","Share a story, ask a question, warn about the road…":"कहानी सुनाएँ, सवाल पूछें, सड़क के बारे में चेताएँ…",
"Create a post":"पोस्ट बनाएँ","Story":"कहानी","Tip":"सुझाव","Question":"सवाल","Poll":"पोल","Review":"रिव्यू","Road alert":"सड़क अलर्ट","Post":"पोस्ट करें","Posting…":"पोस्ट हो रहा है…","Posted!":"पोस्ट हो गया!",
"What would you like to share?":"आप क्या साझा करना चाहेंगे?","Your question":"आपका सवाल","Your poll question":"आपका पोल का सवाल","Tell others about the trip":"दूसरों को यात्रा के बारे में बताएँ","Details (what should travellers know?)":"ब्योरा (यात्रियों को क्या पता होना चाहिए?)",
"Place (optional)":"जगह (वैकल्पिक)","Where? (road, town or toll plaza)":"कहाँ? (सड़क, शहर या टोल प्लाज़ा)","What is happening?":"क्या हो रहा है?","Show this alert for":"यह अलर्ट कितनी देर दिखे","Poll closes in":"पोल कब बंद होगा","+ Add option":"+ विकल्प जोड़ें",
"📷 Add photos (up to 4)":"📷 फ़ोटो जोड़ें (4 तक)","🌍 Public":"🌍 सार्वजनिक","🔒 Connections only":"🔒 सिर्फ़ कनेक्शन","Which trip?":"कौन सी यात्रा?","Your rating":"आपकी रेटिंग","✔ Verified trip":"✔ सत्यापित यात्रा",
"Traffic jam":"ट्रैफ़िक जाम","Accident":"दुर्घटना","Road blocked":"सड़क बंद","Bad road":"ख़राब सड़क","Police checking":"पुलिस जाँच","Toll problem":"टोल की समस्या","Weather":"मौसम","Fuel or CNG":"पेट्रोल या CNG","Other":"अन्य",
"Is it still there?":"क्या अब भी है?","This alert has ended.":"यह अलर्ट ख़त्म हो चुका है।","✔ Answered":"✔ जवाब मिल गया","✔ Best answer":"✔ सबसे अच्छा जवाब","Mark best":"सबसे अच्छा चुनें","Reply":"जवाब दें","Edit":"बदलें","Delete":"हटाएँ","Send":"भेजें",
"Write a comment…":"टिप्पणी लिखें…","Write an answer…":"जवाब लिखें…","No comments yet.":"अभी कोई टिप्पणी नहीं।","No answers yet. Be the first to help.":"अभी कोई जवाब नहीं। पहले मदद करें।","Answer":"जवाब","Comment":"टिप्पणी",
"🔖 Save":"🔖 सेव","🔖 Saved":"🔖 सेव हो गया","↗ Share":"↗ शेयर","Like":"पसंद","Love":"प्यार","Helpful":"काम का","Wow":"वाह","Follow":"फ़ॉलो करें","Following ✔":"फ़ॉलो कर रहे हैं ✔","Connect":"कनेक्ट","Connected":"कनेक्टेड","Request sent":"अनुरोध भेजा","Accept request":"अनुरोध स्वीकारें","Block":"ब्लॉक","Unblock":"अनब्लॉक",
"Edit profile":"प्रोफ़ाइल बदलें","Posts":"पोस्ट","Followers":"फ़ॉलोअर","Trips":"यात्राएँ","Notifications":"सूचनाएँ","No notifications yet.":"अभी कोई सूचना नहीं।","reacted to your post":"ने आपकी पोस्ट पर प्रतिक्रिया दी","commented on your post":"ने आपकी पोस्ट पर टिप्पणी की","replied to your comment":"ने आपकी टिप्पणी का जवाब दिया","started following you":"ने आपको फ़ॉलो करना शुरू किया","wants to connect with you":"आपसे जुड़ना चाहते हैं","accepted your connection":"ने आपका कनेक्शन स्वीकार किया","chose your answer as the best":"ने आपके जवाब को सबसे अच्छा चुना",
"Search":"खोजें","People, places, #tags or words":"लोग, जगहें, #टैग या शब्द","People":"लोग","Tags":"टैग","Nothing found.":"कुछ नहीं मिला।","🔥 Trending tags":"🔥 ट्रेंडिंग टैग","📍 Popular places":"📍 लोकप्रिय जगहें","👥 People to follow":"👥 फ़ॉलो करने लायक़ लोग",
"Post options":"पोस्ट के विकल्प","✏️ Edit text":"✏️ टेक्स्ट बदलें","🗑️ Delete post":"🗑️ पोस्ट हटाएँ","🚩 Report this post":"🚩 इस पोस्ट की रिपोर्ट करें","🔗 Copy link":"🔗 लिंक कॉपी करें","Report this post":"इस पोस्ट की रिपोर्ट करें","← Back to the feed":"← फ़ीड पर वापस",
"Nothing here yet. Be the first to share a trip story!":"अभी यहाँ कुछ नहीं है। पहली यात्रा-कहानी आप सुनाएँ!","Follow people and agencies to see their posts here.":"यहाँ पोस्ट देखने के लिए लोगों और एजेंसियों को फ़ॉलो करें।","Posts you save will be here.":"आपकी सेव की हुई पोस्ट यहाँ दिखेंगी।","No road alerts right now. Safe travels!":"अभी कोई सड़क अलर्ट नहीं। सुरक्षित यात्रा!","No questions yet. Ask the first one!":"अभी कोई सवाल नहीं। पहला सवाल आप पूछें!",
"No phone numbers, emails or links. Be kind. Your first name and last initial are shown.":"फ़ोन नंबर, ईमेल या लिंक नहीं। विनम्र रहें। आपका पहला नाम और अंतिम नाम का पहला अक्षर दिखता है।","just now":"अभी अभी","Poll ended":"पोल ख़त्म","Link copied.":"लिंक कॉपी हो गया।","Saved.":"सेव हो गया।",
"Your final bill is made after the trip, from the actual distance travelled.":"आपका फ़ाइनल बिल यात्रा के बाद, असल में तय की गई दूरी से बनेगा।","You can change the number.":"आप यह संख्या बदल सकते हैं।","📍 Suggest distance from map":"📍 नक्शे से दूरी का सुझाव","Looking up the road distance…":"सड़क की दूरी खोज रहे हैं…","Could not find these places on the map. Please type the approximate distance yourself.":"नक्शे पर ये जगहें नहीं मिलीं। कृपया अंदाज़ा दूरी ख़ुद भरें।",
"Coupon code (optional)":"कूपन कोड (वैकल्पिक)","Coupon":"कूपन","This coupon code is not valid for this agency.":"यह कूपन कोड इस एजेंसी के लिए सही नहीं है।","This coupon has expired.":"यह कूपन समाप्त हो चुका है।","This coupon has been fully used.":"यह कूपन पूरा इस्तेमाल हो चुका है।",
"Download bill (PDF)":"बिल डाउनलोड (PDF)","Book again":"दोबारा बुक करें","Proof photos":"सबूत की फ़ोटो","Photos taken by the driver or the agency during your trip.":"आपकी यात्रा के दौरान ड्राइवर या एजेंसी द्वारा ली गई फ़ोटो।","No photos yet.":"अभी कोई फ़ोटो नहीं।","Odometer at start":"शुरू में ओडोमीटर","Odometer at end":"अंत में ओडोमीटर","Toll receipt":"टोल की रसीद","Parking receipt":"पार्किंग की रसीद",
"Scan with any UPI app. The money goes straight to the agency. No extra fee.":"किसी भी UPI ऐप से स्कैन करें। पैसा सीधे एजेंसी को जाता है। कोई अतिरिक्त शुल्क नहीं।","This is the account your agency keeps for you.":"यह वह हिसाब है जो आपकी एजेंसी आपके नाम रखती है।",
"This vehicle is not available now. Please choose another.":"यह वाहन अभी उपलब्ध नहीं है। कृपया दूसरा चुनें।","GST is not charged on this bill.":"इस बिल पर GST नहीं लगा है।",
"Toll, as per receipts":"टोल, रसीद के अनुसार","Parking, as per receipts":"पार्किंग, रसीद के अनुसार",
"Toll: extra, as per receipts":"टोल: अलग से, रसीद के अनुसार","Toll: included in the fare":"टोल: किराये में शामिल",
"Parking: extra, as per receipts":"पार्किंग: अलग से, रसीद के अनुसार","Parking: not charged":"पार्किंग: नहीं लगेगी",
"Night driving allowance (10 PM to 6 AM)":"रात की ड्राइविंग भत्ता (रात 10 से सुबह 6)","Peak-time pricing":"भीड़ के समय की दर","Off-peak discount":"कम भीड़ की छूट",
"Service fee":"सेवा शुल्क","Estimate only. Final amount after the trip.":"यह सिर्फ़ अनुमान है। फ़ाइनल रकम यात्रा के बाद।",
"It is made from the real distance, nights and extras.":"यह असली दूरी, रातों और अतिरिक्त खर्च से बनेगा।",
"Fuel and toll for your own car are yours.":"आपकी अपनी कार का ईंधन और टोल आपका रहेगा।","Refundable security deposit: ":"वापसी योग्य सिक्योरिटी जमा: ","(not part of the bill).":"(बिल का हिस्सा नहीं)।",
"Fill in the details to see your estimate.":"अनुमान देखने के लिए जानकारी भरें।",
"Enter an approximate distance. It is only for the estimate. Your final bill is made from the real distance after the trip.":"अंदाज़ा दूरी भरें। यह सिर्फ़ अनुमान के लिए है। फ़ाइनल बिल यात्रा के बाद असली दूरी से बनेगा।",
"Pick today or a future date.":"आज या आगे की तारीख़ चुनें।","Choose the pickup time.":"पिकअप समय चुनें।",
"For a trip today, choose a pickup time at least one hour from now.":"आज की यात्रा के लिए पिकअप समय अभी से कम से कम एक घंटा बाद का चुनें।",
"This vehicle is not available on those dates. Please choose another date or vehicle.":"यह वाहन उन तारीख़ों पर उपलब्ध नहीं है। कृपया दूसरी तारीख़ या वाहन चुनें।",
"Enter the pickup and the drop place.":"पिकअप और ड्रॉप की जगह भरें।","Enter where you want to go.":"जहाँ जाना है वह भरें।",
"Tell us your car model or number, so the agency knows what the driver will drive.":"अपनी कार का मॉडल या नंबर बताएँ, ताकि एजेंसी को पता रहे ड्राइवर कौन सी कार चलाएगा।",
"Type From and To first.":"पहले कहाँ से और कहाँ तक भरें।","The last day cannot be before the first day.":"आख़िरी दिन पहले दिन से पहले नहीं हो सकता।",
"Bookings can be up to 30 days. For longer, call the agency.":"बुकिंग 30 दिन तक की हो सकती है। इससे लंबी के लिए एजेंसी को कॉल करें।",
"Enter how many hours you need.":"कितने घंटे चाहिए वह भरें।",
"No internet connection. Please try again.":"इंटरनेट नहीं है। कृपया फिर कोशिश करें।","Server error. Please try again in a moment.":"सर्वर में गड़बड़ी। कृपया थोड़ी देर बाद फिर कोशिश करें।","Something went wrong.":"कुछ गड़बड़ हो गई।",
"Wrong password or mobile number.":"मोबाइल नंबर या पासवर्ड ग़लत है।","This booking link is not valid":"यह बुकिंग लिंक सही नहीं है","This booking link is not valid.":"यह बुकिंग लिंक सही नहीं है।",
"Please check the link you received, or ask your travel agency to send it again.":"कृपया मिला हुआ लिंक जाँचें, या अपनी ट्रैवल एजेंसी से दोबारा भेजने को कहें।","Browse all agencies":"सभी एजेंसियाँ देखें","Try again":"फिर कोशिश करें","Retry":"फिर कोशिश करें",
"We could not load this page":"यह पेज लोड नहीं हो सका",
"Book directly":"सीधे बुक करें","Book your travel agency directly":"अपनी ट्रैवल एजेंसी से सीधे बुक करें","Find a ride":"सवारी ढूँढें","Madhya Pradesh":"मध्य प्रदेश",
"Cabs, self-drive cars, bike rentals, bike rides and drivers for your own car. Pick a trusted local agency, see an honest estimate, pay the real bill after the trip.":"कैब, सेल्फ़-ड्राइव कार, किराये की बाइक, बाइक राइड और आपकी अपनी कार के लिए ड्राइवर। भरोसेमंद स्थानीय एजेंसी चुनें, ईमानदार अनुमान देखें, यात्रा के बाद असली बिल भरें।",
"Honest billing":"ईमानदार बिलिंग","Book direct":"सीधे बुकिंग","Safety":"सुरक्षा",
"Your estimate comes first. The final bill is made after the trip from the real distance.":"पहले आपको अनुमान मिलता है। फ़ाइनल बिल यात्रा के बाद असली दूरी से बनता है।",
"You book the agency itself. You know who is driving, and you can call them.":"आप सीधे एजेंसी से बुक करते हैं। आपको पता होता है कौन चला रहा है, और आप उन्हें कॉल कर सकते हैं।",
"4-digit trip PIN, live trip sharing, SOS and the agency helpline.":"4 अंकों का ट्रिप पिन, लाइव यात्रा शेयर, SOS और एजेंसी हेल्पलाइन।",
"Our rules, in simple words":"हमारे नियम, आसान शब्दों में",
"Distance you type is only for the estimate. The final bill uses the real distance (odometer) after the trip.":"आपकी भरी हुई दूरी सिर्फ़ अनुमान के लिए है। फ़ाइनल बिल यात्रा के बाद असली दूरी (ओडोमीटर) से बनता है।",
"How it works":"यह कैसे काम करता है","Choose":"चुनें","See the estimate":"अनुमान देखें","Take the trip":"यात्रा करें","Pay the real bill":"असली बिल भरें",
"Pick the service and tell us where and when.":"सेवा चुनें और बताएँ कहाँ और कब।","Distance is only an idea. Nothing is charged now.":"दूरी सिर्फ़ एक अंदाज़ा है। अभी कुछ नहीं कटेगा।",
"Share the 4-digit PIN with the driver to start.":"शुरू करने के लिए ड्राइवर को 4 अंकों का पिन बताएँ।","After the trip you see the final bill with every line.":"यात्रा के बाद आपको हर लाइन के साथ फ़ाइनल बिल दिखेगा।",
"Available now":"अभी उपलब्ध","Open an agency's own page to see everything it offers.":"एजेंसी का अपना पेज खोलें और सब कुछ देखें।","Agency name or city":"एजेंसी का नाम या शहर","No agency found.":"कोई एजेंसी नहीं मिली।",
"Nothing here yet. Try another service.":"अभी यहाँ कुछ नहीं है। दूसरी सेवा चुनें।","Sort":"क्रम","Best rated":"सबसे अच्छी रेटिंग","Price: low to high":"कीमत: कम से ज़्यादा",
"One way or round trip, with a driver":"एक तरफ़ा या राउंड ट्रिप, ड्राइवर के साथ","Rent a car by the day or hour":"कार दिन या घंटे के हिसाब से किराये पर","Two-wheeler by the day or hour":"दोपहिया दिन या घंटे के हिसाब से","A rider takes you, door to door":"राइडर आपको दरवाज़े से दरवाज़े तक ले जाएगा","Your car, our trusted driver":"आपकी कार, हमारा भरोसेमंद ड्राइवर","Tourist buses for groups":"समूह के लिए टूरिस्ट बसें",
"Shared seats on scheduled trips":"तय यात्राओं में साझा सीटें","Not travelling alone? Book one or more seats on a trip the agency is already running, and pay only for your seats.":"अकेले नहीं जा रहे? एजेंसी की चल रही यात्रा में एक या ज़्यादा सीट बुक करें और सिर्फ़ अपनी सीट का भुगतान करें।",
"Book seats":"सीट बुक करें","Full":"भरी हुई","/seat":"/सीट","Number of seats":"सीटों की संख्या","Total":"कुल","Seats reserved ✅":"सीटें आरक्षित ✅","Find it in My trips to pay or cancel.":"भुगतान या रद्द करने के लिए मेरी यात्राएँ में देखें।","Shared seats":"साझा सीटें","Cancel seats":"सीटें रद्द करें","Cancel these seats?":"ये सीटें रद्द करें?","Seats cancelled.":"सीटें रद्द हो गईं।","Yes, cancel":"हाँ, रद्द करें",
"Not paid yet":"अभी भुगतान नहीं हुआ","Payment sent, waiting for the agency":"भुगतान भेजा, एजेंसी की पुष्टि का इंतज़ार","✔ Paid":"✔ भुगतान हो गया","Paid":"भुगतान हो गया",
"Request sent ✅":"अनुरोध भेजा गया ✅","will confirm your booking. You will see the driver and the trip PIN in":"आपकी बुकिंग की पुष्टि करेगी। ड्राइवर और ट्रिप पिन आपको यहाँ दिखेंगे:",
"Nothing is charged now. After the trip you will see the":"अभी कुछ नहीं कटेगा। यात्रा के बाद आपको दिखेगा","made from the real distance and extras.":"जो असली दूरी और अतिरिक्त खर्च से बनेगा।",
"Review and confirm →":"देखें और पक्का करें →","Review and confirm":"देखें और पक्का करें","Request booking":"बुकिंग भेजें","Sending…":"भेज रहे हैं…","Service":"सेवा","Route":"रास्ता","Your car":"आपकी कार","Pickup":"पिकअप","Going to":"कहाँ जा रहे हैं","Distance idea":"दूरी का अंदाज़ा","(only an idea)":"(सिर्फ़ अंदाज़ा)","Last day":"आख़िरी दिन","Nights away":"रात बाहर","Hours":"घंटे","Pickup time":"पिकअप समय",
"Round trip or more than one day":"राउंड ट्रिप या एक दिन से ज़्यादा","Where are you going? (optional)":"कहाँ जा रहे हैं? (वैकल्पिक)","Extra hours you may need (idea)":"अतिरिक्त घंटे जो लग सकते हैं (अंदाज़ा)",
"About how many km will you ride or drive? (optional)":"लगभग कितने किमी चलाएँगे? (वैकल्पिक)","Where should the driver come?":"ड्राइवर कहाँ आए?","e.g. Bhopal":"जैसे भोपाल","e.g. Indore":"जैसे इंदौर","auto":"अपने आप","– whole trip":"– पूरी यात्रा",
"Extra km:":"अतिरिक्त किमी:","counted from the real reading after the trip.":"यात्रा के बाद असली रीडिंग से गिने जाएँगे।",
"Login":"लॉगिन","Register":"रजिस्टर","Log out":"लॉग आउट","Logged out.":"लॉग आउट हो गए।","Name":"नाम","Mobile number":"मोबाइल नंबर","Password":"पासवर्ड","Show password":"पासवर्ड दिखाएँ","Forgot password?":"पासवर्ड भूल गए?","Reset password":"पासवर्ड बदलें","New password":"नया पासवर्ड","Save new password":"नया पासवर्ड सेव करें","Send code":"कोड भेजें","6-digit code sent on WhatsApp":"WhatsApp पर भेजा 6 अंकों का कोड","Code sent on WhatsApp.":"कोड WhatsApp पर भेजा गया।",
"Please log in to see your trips.":"अपनी यात्राएँ देखने के लिए लॉगिन करें।","No trips yet.":"अभी कोई यात्रा नहीं।","Book a ride":"सवारी बुक करें",
"Waiting for the agency":"एजेंसी की पुष्टि का इंतज़ार","Confirmed":"पक्की","On the trip":"यात्रा जारी","Completed":"पूरी हुई","Cancelled":"रद्द","Declined by agency":"एजेंसी ने मना किया",
"Final bill":"फ़ाइनल बिल","Estimate":"अनुमान","not final":"अंतिम नहीं","Idea you gave":"आपका अंदाज़ा","Real distance":"असली दूरी","Trip PIN":"ट्रिप पिन","Tell it to the driver only when you board.":"सिर्फ़ गाड़ी में बैठते समय ड्राइवर को बताएँ।",
"Call driver":"ड्राइवर को कॉल","Call agency":"एजेंसी को कॉल","Share trip":"यात्रा शेयर करें","Yatra pass":"यात्रा पास","Cancel trip":"यात्रा रद्द करें","Rate this trip":"यात्रा को रेटिंग दें","Question this bill":"इस बिल पर सवाल","Send bill":"बिल भेजें","More actions":"और विकल्प","Pay in advance (optional)":"पहले से भुगतान (वैकल्पिक)","Payment sent. Waiting for the agency to confirm.":"भुगतान भेजा। एजेंसी की पुष्टि का इंतज़ार।",
"Issue raised: follow it":"शिकायत दर्ज: देखें","Back":"वापस","Close":"बंद करें","Submit":"भेजें","Comment (optional)":"टिप्पणी (वैकल्पिक)","Thank you!":"धन्यवाद!",
"Emergency":"आपातकाल","If you are in danger, call the police now.":"अगर आप ख़तरे में हैं, तो अभी पुलिस को कॉल करें।","Call 112":"112 पर कॉल करें","Women helpline 1091":"महिला हेल्पलाइन 1091","You can also alert 99yatra support about this trip.":"आप इस यात्रा के बारे में 99यात्रा सपोर्ट को भी बता सकते हैं।","Alert support":"सपोर्ट को बताएँ","Support has been alerted.":"सपोर्ट को सूचित कर दिया गया।",
"What is wrong?":"क्या ग़लत है?","Send to agency":"एजेंसी को भेजें","Sent. The agency will reply.":"भेज दिया। एजेंसी जवाब देगी।",
"This is your final bill.":"यह आपका फ़ाइनल बिल है।","This is only the estimate. You may pay in advance, or wait for the final bill.":"यह सिर्फ़ अनुमान है। आप पहले भुगतान कर सकते हैं या फ़ाइनल बिल का इंतज़ार कर सकते हैं।",
"After paying, enter the 12-digit UPI reference number":"भुगतान के बाद 12 अंकों का UPI रेफ़रेंस नंबर भरें","I have paid by UPI":"मैंने UPI से भुगतान किया","I have paid":"मैंने भुगतान कर दिया","I will pay cash to the driver":"मैं ड्राइवर को नकद दूँगा/दूँगी","Sent to the agency.":"एजेंसी को भेज दिया।","or":"या","UPI ID:":"UPI ID:",
"Link copied.":"लिंक कॉपी हो गया।","Share":"शेयर करें","Packages & airport transfers":"पैकेज और एयरपोर्ट ट्रांसफ़र","Fares & cancellation":"किराया और रद्दीकरण","Privacy":"गोपनीयता","Bus seats & packages":"बस सीट और पैकेज","Guidelines":"दिशानिर्देश","Skip to content":"सामग्री पर जाएँ",
"By registering you accept our":"रजिस्टर करके आप हमारी","privacy notice":"गोपनीयता सूचना","fare and cancellation policy":"किराया और रद्दीकरण नीति","and":"और",
"Your earlier details are filled in.":"आपकी पहले की जानकारी भर दी गई है।","Agencies and drivers: please use the 99yatra Agency app.":"एजेंसी और ड्राइवर कृपया 99यात्रा एजेंसी ऐप का उपयोग करें।",
"Our control room:":"हमारा कंट्रोल रूम:","99yatra connects you with your travel agency. The agency is responsible for the trip.":"99यात्रा आपको आपकी ट्रैवल एजेंसी से जोड़ती है। यात्रा की ज़िम्मेदारी एजेंसी की है।","Women helpline":"महिला हेल्पलाइन",
};
const DK=Object.keys(D).sort((a,b)=>b.length-a.length).map(k=>[k,D[k]]);
let lang="en",busy=false;
function trans(s){
 if(!/\S/.test(s))return s;let o=s;
 for(const [re,r] of RX)o=o.replace(re,r);
 for(const [k,v] of DK)if(o.indexOf(k)>-1)o=o.split(k).join(v);
 return o;
}
function textNode(n){
 const p=n.parentNode;if(!p||/^(SCRIPT|STYLE|TEXTAREA|NOSCRIPT)$/.test(p.nodeName))return;
 if(lang!=="hi"){if(n.__en!==undefined&&n.data===n.__hi)n.data=n.__en;n.__en=undefined;n.__hi=undefined;return}
 if(n.__hi!==undefined&&n.data===n.__hi)return;
 const out=trans(n.data);if(out!==n.data){n.__en=n.data;n.__hi=out;n.data=out}else{n.__en=undefined;n.__hi=undefined}
}
const ATTR=["placeholder","aria-label","title"];
function attrs(e){
 for(const a of ATTR){if(!e.hasAttribute||!e.hasAttribute(a))continue;const k="data-en-"+a,cur=e.getAttribute(a);
  if(lang==="hi"){const orig=e.getAttribute(k);if(orig!==null&&trans(orig)===cur)continue;const o=trans(cur);if(o!==cur){e.setAttribute(k,cur);e.setAttribute(a,o)}}
  else if(e.hasAttribute(k)){e.setAttribute(a,e.getAttribute(k));e.removeAttribute(k)}}
}
function walk(root){
 if(!root)return;
 if(root.nodeType===3)return textNode(root);
 if(root.nodeType!==1)return;
 attrs(root);
 const w=document.createTreeWalker(root,NodeFilter.SHOW_ELEMENT|NodeFilter.SHOW_TEXT);
 let n;while(n=w.nextNode()){if(n.nodeType===3)textNode(n);else attrs(n)}
}
const mo=new MutationObserver(ms=>{
 if(busy)return;busy=true;
 try{for(const m of ms){if(m.type==="childList")m.addedNodes.forEach(walk);else if(m.type==="characterData")textNode(m.target)}}finally{busy=false}
});
function start(){mo.observe(document.body,{childList:true,subtree:true,characterData:true})}
window.MYHI={set(l){lang=l==="hi"?"hi":"en";busy=true;try{walk(document.body);const t=document.querySelector("title");if(t&&lang==="en"&&t.__en)t.textContent=t.__en}finally{busy=false}},trans};
if(document.body)start();else document.addEventListener("DOMContentLoaded",start);
})();
