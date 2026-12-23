<?php
ini_set('display_errors','0');
require __DIR__.'/vendor/autoload.php';
session_set_cookie_params(['secure'=>true,'httponly'=>true,'samesite'=>'Lax','path'=>'/api']);
session_start();
$app = \Slim\Factory\AppFactory::create();
$app->setBasePath('/api');
$app->addBodyParsingMiddleware();
$app->addRoutingMiddleware();
$app->addErrorMiddleware(false,false,false);
function reply($res,$data,$status=200) {
    $res->getBody()->write(json_encode($data));
    return $res->withStatus($status)->withHeader('Content-Type','application/json')->withHeader('Cache-Control','no-store');
}
$app->get('/hello',fn($req,$res)=>reply($res,['status'=>'success','framework'=>'Slim']));
foreach (['/login'=>'lecturer','/student/login'=>'student','/advisor/login'=>'advisor'] as $path=>$role) {
    $app->post($path,function($req,$res) use ($role) {
        $data=$req->getParsedBody();
        $name=$data['username']??null; $pass=$data['password']??null;
        if (!is_string($name)||!is_string($pass)||strlen($name)>100||strlen($pass)>256||$name===''||$pass==='') return reply($res,['success'=>false,'message'=>'Invalid credentials'],400);
        require __DIR__.'/includes/db.php';
        $stmt=$pdo->prepare('SELECT user_id, full_name, username, role, image, password FROM users WHERE username=? AND role=?');
        $stmt->execute([$name,$role]); $user=$stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user||!password_verify($pass,$user['password'])) return reply($res,['success'=>false,'message'=>'Invalid credentials'],401);
        session_regenerate_id(true);
        $_SESSION['identity']=['username'=>$user['username'],'role'=>$role];
        unset($user['password']);
        $user['image']=$user['image']??'default.jpg';
        if ($role==='student') return reply($res,['success'=>true,'studentID'=>$user['username'],'studentName'=>$user['full_name']]);
        return reply($res,['success'=>true,'user'=>$user]);
    });
}
$app->post('/logout', function($req,$res) {
    $_SESSION=[]; session_destroy();
    return reply($res,['success'=>true]);
});
$app->get('/session',function($req,$res){
    return isset($_SESSION['identity']) ? reply($res,$_SESSION['identity']) : reply($res,['error'=>'Login required'],401);
});
function readRoute($app,$path,$roles,$sql,$own=false) {
    $app->get($path,function($req,$res,$args) use($roles,$sql,$own){
        $identity=$_SESSION['identity']??null;
        if (!$identity) return reply($res,['error'=>'Login required'],401);
        if (!in_array($identity['role'],$roles,true)) return reply($res,['error'=>'Forbidden'],403);
        if ($own && $identity['username']!==($args['studentID']??null)) return reply($res,['error'=>'Forbidden'],403);
        require __DIR__.'/includes/db.php';
        $stmt=$pdo->prepare($sql); $stmt->execute(array_values($args));
        return reply($res,$stmt->fetchAll(PDO::FETCH_ASSOC));
    });
}
readRoute($app,'/course',['lecturer'],'SELECT CourseCode, CourseName, CreditHours FROM course_list');
readRoute($app,'/students',['lecturer'],'SELECT studentID, studentName, studentEmail FROM student_list');
readRoute($app,'/assessment/{CourseCode}',['lecturer'],'SELECT * FROM assessment WHERE CourseCode=?');
readRoute($app,'/student/courses/{studentID}',['student'],'SELECT c.CourseCode,c.CourseName FROM student_course sc JOIN course_list c ON c.CourseCode=sc.CourseCode WHERE sc.studentID=?',true);
readRoute($app,'/advisor/students',['advisor'],'SELECT studentID,studentName FROM student_list');
readRoute($app,'/advisor/performance',['advisor'],'SELECT sc.studentID,s.studentName,sc.CourseCode,a.assessmentID,a.AssessmentName,a.ComponentType,a.Percentage,m.mark FROM student_course sc JOIN student_list s ON s.studentID=sc.studentID LEFT JOIN assessment a ON a.CourseCode=sc.CourseCode LEFT JOIN mark m ON m.studentID=sc.studentID AND m.assessmentID=a.assessmentID');
readRoute($app,'/api/courses',['advisor'],'SELECT CourseCode,CourseName FROM course_list');

readRoute($app,'/mark/{CourseCode}',['lecturer'],'SELECT sc.studentID,a.assessmentID,m.mark AS mark FROM student_course sc JOIN assessment a ON a.CourseCode=sc.CourseCode LEFT JOIN mark m ON m.studentID=sc.studentID AND m.assessmentID=a.assessmentID WHERE sc.CourseCode=?');
readRoute($app,'/students/{CourseCode}',['lecturer'],'SELECT s.studentID,s.studentName FROM student_list s JOIN student_course sc ON s.studentID=sc.studentID WHERE sc.CourseCode=?');
readRoute($app,'/result/{CourseCode}',['lecturer'],'SELECT s.studentID,s.studentName,a.assessmentID,a.AssessmentName AS assessmentName,a.Percentage AS percentage,m.mark FROM student_list s JOIN student_course sc ON s.studentID=sc.studentID JOIN assessment a ON a.CourseCode=sc.CourseCode LEFT JOIN mark m ON m.studentID=s.studentID AND m.assessmentID=a.assessmentID WHERE sc.CourseCode=? ORDER BY s.studentID,a.assessmentID');
readRoute($app,'/dashboard/totalStudentsByCourse',['lecturer'],'SELECT c.CourseName,COUNT(sc.studentID) AS totalStudents FROM course_list c LEFT JOIN student_course sc ON c.CourseCode=sc.CourseCode GROUP BY c.CourseCode,c.CourseName');
readRoute($app,'/student/assessment-summary/{studentID}',['student'],"SELECT a.assessmentID,c.CourseCode,c.CourseName,a.AssessmentName,a.Percentage AS MaxScore,ROUND(m.mark*a.Percentage/100,2) AS mark,m.mark AS percentageMark,COALESCE(ga.status,'Not Requested') AS status FROM mark m JOIN assessment a ON m.assessmentID=a.assessmentID JOIN course_list c ON a.CourseCode=c.CourseCode LEFT JOIN grade_appeal ga ON ga.studentID=m.studentID AND ga.assessmentID=m.assessmentID WHERE m.studentID=?",true);
readRoute($app,'/student/carry/{studentID}',['student'],'SELECT sc.studentID,s.studentName,sc.CourseCode,a.assessmentID,a.AssessmentName,a.ComponentType,a.Percentage,m.mark FROM student_course sc JOIN student_list s ON s.studentID=sc.studentID JOIN assessment a ON a.CourseCode=sc.CourseCode LEFT JOIN mark m ON m.studentID=sc.studentID AND m.assessmentID=a.assessmentID WHERE sc.studentID=?',true);
readRoute($app,'/api/notes/{studentID}',['advisor'],'SELECT noteID,studentID,note,meeting_date,created_at FROM advisor_note WHERE studentID=? ORDER BY created_at DESC');
readRoute($app,'/lecturer/appeals/pending-count',['lecturer'],"SELECT COUNT(*) AS total FROM grade_appeal WHERE status='Pending'");
function academicRanking($pdo) {
 $rows=$pdo->query('SELECT studentID,studentName,ROUND(AVG(total),2) AS avg_mark FROM (SELECT s.studentID,s.studentName,sc.CourseCode,SUM(COALESCE(m.mark,0)*a.Percentage/100) AS total FROM student_list s JOIN student_course sc ON s.studentID=sc.studentID JOIN assessment a ON a.CourseCode=sc.CourseCode LEFT JOIN mark m ON m.studentID=s.studentID AND m.assessmentID=a.assessmentID GROUP BY s.studentID,s.studentName,sc.CourseCode) t GROUP BY studentID,studentName ORDER BY avg_mark DESC,studentID')->fetchAll();
 $last=null; $rank=0; foreach($rows as $i=>&$r){if($last===null || (float)$r['avg_mark']!==$last) $rank=$i+1; $last=(float)$r['avg_mark']; $r['position']=$rank; $r['rank']=$rank; $r['totalStudents']=count($rows); $r['topPercent']=round(100*$rank/count($rows),2);} unset($r); return $rows;
}
$app->get('/advisees/ranking',function($req,$res){$id=$_SESSION['identity']??null;if(!$id)return reply($res,['error'=>'Login required'],401);if($id['role']!=='advisor')return reply($res,['error'=>'Forbidden'],403);require __DIR__.'/includes/db.php';return reply($res,academicRanking($pdo));});
$app->get('/student/ranking/{studentID}',function($req,$res,$args){$id=$_SESSION['identity']??null;if(!$id)return reply($res,['error'=>'Login required'],401);if($id['role']!=='student'||$id['username']!==$args['studentID'])return reply($res,['error'=>'Forbidden'],403);require __DIR__.'/includes/db.php';foreach(academicRanking($pdo) as $r){if($r['studentID']===$id['username'])return reply($res,$r);}return reply($res,['error'=>'Student not found'],404);});
$app->run();
