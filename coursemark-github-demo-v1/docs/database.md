# Database Architecture

CourseMark App uses a relational MySQL database with eight tables to manage academic performance records.

## Entity Relationship Diagram

```mermaid
erDiagram
    student_list ||--o{ student_course : registers
    course_list ||--o{ student_course : contains
    course_list ||--o{ assessment : includes
    assessment ||--o{ mark : receives
    student_list ||--o{ mark : earns
    student_list ||--o{ grade_appeal : submits
    assessment ||--o{ grade_appeal : concerns
    student_list ||--o{ advisor_note : receives
    users {
        int user_id PK
        string username
        string role
    }
```

## Database Tables

| Table | Purpose |
|---|---|
| users | Authentication and user roles |
| course_list | Course information |
| student_list | Student records |
| student_course | Course registration |
| assessment | Assessment components |
| mark | Student marks |
| grade_appeal | Grade appeals |
| advisor_note | Academic advisor notes |

## Demonstration Dataset

- 3 courses
- 5 students
- 12 course registrations
- 12 assessment components
- 48 mark records
- 2 grade appeals
- 5 advisor notes

## Weighted Mark Calculation

Weighted mark = (Raw mark / 100) × Assessment percentage

## Data Privacy

The hosted demonstration uses synthetic academic data. Database credentials must be configured separately and must not be committed to GitHub.
