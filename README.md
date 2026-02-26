# FilmAura

FilmAura is a public movie review platform that enables users to explore films, watch trailers, post reviews, participate in discussions, and engage with a community-driven chat system.

The platform combines structured movie data with interactive social features, providing both information access and user engagement within a single system.

---

## Features

### User Features

- User registration and login  
- Role-based authentication (User / Admin)  
- Add, edit, and delete reviews  
- Create personalized movie clusters (collections)
- Set clusters as public or private
- Publish curated movie lists to other users
- Ratings system  
- Search functionality for movies  
- Watch embedded movie trailers  
- Community chat rooms for topic-based discussions  
- Email-based password recovery using PHPMailer  


### Admin Features

- Admin dashboard  
- Add, edit, and delete movies  
- Review management  
- Comment moderation via Gemini Flash API  
- Image upload and content management  

---

## Technical Stack

### Frontend
- HTML  
- CSS  
- JavaScript  
- Bootstrap  

### Backend
- PHP  

### Database
- MySQL  

### Server Environment
- XAMPP  

### External Integrations
- PHPMailer (SMTP-based email handling)  
- Gemini Flash API (implemented for AI-based content moderation during development and testing)  

---

## System Architecture Overview

FilmAura follows a structured client-server model:

- Frontend handles UI rendering and user interaction.  
- PHP manages authentication, routing, session handling, and business logic.  
- MySQL stores user data, movie details, reviews, and chat records.  
- PHPMailer handles secure password recovery via email.  
- Gemini Flash API performs automated moderation on user comments.  

---

## Database Design

Core tables include:

- users  
- admins  
- movies  
- reviews  
- ratings  
- chat_rooms  
- chat_messages 
- users  
- admins  
- movies  
- reviews  
- ratings  
- chat_rooms  
- chat_messages  
- clusters  
- cluster_movies   

The schema supports role-based access control, relational integrity, and structured content moderation.

---

## My Contribution

- Designed and implemented the complete frontend (UI/UX)  
- Integrated backend APIs into the frontend  
- Implemented external API integration for comment moderation (Gemini Flash)  
- Built responsive layouts using Bootstrap  
- Improved usability and user interaction flow  

---

## How to Run Locally

1. Clone the repository  
2. Move the project folder into the XAMPP `htdocs` directory  
3. Import the MySQL database into phpMyAdmin  
4. Configure database credentials in the project  
5. Start Apache and MySQL from XAMPP  
6. Access via `http://localhost/FilmAura`  

---

## Future Improvements

- Deployment to live hosting environment  
- Enhanced real-time chat using WebSockets  
- Recommendation engine based on user ratings  
- Improved UI personalization  