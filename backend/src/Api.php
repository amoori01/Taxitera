<?php
declare(strict_types=1);

namespace TaxiTera;

use PDO;
use PDOException;
use Throwable;

final class Api
{
    private PDO $db;

    public function __construct()
    {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_PORT') ?: '3306', getenv('DB_NAME') ?: 'taxitera_db');
        $this->db = new PDO($dsn, getenv('DB_USER') ?: 'root', getenv('DB_PASS') ?: '', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }

    public function handle(string $method, string $path): never
    {
        try {
            $method = strtoupper($method);
            $path = '/' . trim(preg_replace('#^/api/?#', '', $path) ?? '', '/');
            $input = $this->input();

            if ($method === 'GET' && $path === '/health') {
                $this->send(['data' => ['status' => 'ok', 'service' => 'taxitera-api', 'environment' => getenv('APP_ENV') ?: 'local']]);
            }
            if ($method === 'POST' && $path === '/auth/register') $this->register($input);
            if ($method === 'POST' && $path === '/auth/login') $this->login($input);
            if ($method === 'POST' && $path === '/auth/logout') { $this->user(); $this->send(null, 204); }
            if ($path === '/profile' && in_array($method, ['GET', 'PUT'], true)) $this->profile($method, $input);

            if ($method === 'GET' && $path === '/stations') $this->listStations(false);
            if (preg_match('#^/stations/(\d+)$#', $path, $m) && $method === 'GET') $this->station((int)$m[1], false);
            if ($method === 'GET' && $path === '/transport-types') $this->listTypes(false);
            if ($method === 'GET' && $path === '/routes') $this->listRoutes(false);
            if (preg_match('#^/routes/(\d+)$#', $path, $m) && $method === 'GET') $this->route((int)$m[1], false);
            if (preg_match('#^/routes/(\d+)/(stops|points)$#', $path, $m) && $method === 'GET') $this->routeChildren((int)$m[1], $m[2]);
            if ($method === 'GET' && $path === '/help-guides') $this->guides(false);
            if ($method === 'GET' && $path === '/notifications') { $u = $this->user(); $this->notifications((int)$u['user_id']); }
            if ($path === '/saved-routes' && in_array($method, ['GET', 'POST'], true)) $this->savedRoutes($method, $input);
            if (preg_match('#^/saved-routes/(\d+)$#', $path, $m) && $method === 'DELETE') $this->unsave((int)$m[1]);

            if (str_starts_with($path, '/admin/')) {
                $this->user(true);
                $this->admin($method, substr($path, 7), $input);
            }
            $this->error(404, 'not_found', 'The requested endpoint was not found.');
        } catch (ApiError $e) {
            $this->error($e->status, $e->errorCode, $e->getMessage(), $e->details);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') $this->error(409, 'conflict', 'The requested change conflicts with existing data.');
            error_log('TaxiTera database error: ' . $e->getMessage());
            $this->error(500, 'server_error', 'An unexpected server error occurred.');
        } catch (Throwable $e) {
            error_log('TaxiTera API error: ' . $e->getMessage());
            $this->error(500, 'server_error', 'An unexpected server error occurred.');
        }
    }

    private function input(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === '' || $raw === false) return [];
        $data = json_decode($raw, true);
        if (!is_array($data)) throw new ApiError(400, 'invalid_json', 'Request body must be a JSON object.');
        return $data;
    }

    private function register(array $in): never
    {
        $name = $this->string($in, 'full_name', 1, 120);
        $phone = $this->phone($in['phone'] ?? null);
        $password = $this->string($in, 'password', 8, 200);
        $st = $this->db->prepare('INSERT INTO users (full_name, phone, password_hash) VALUES (?, ?, ?)');
        $st->execute([$name, $phone, password_hash($password, PASSWORD_DEFAULT)]);
        $id = (int)$this->db->lastInsertId();
        $this->send(['data' => ['token' => $this->token($id, 'commuter'), 'token_type' => 'Bearer', 'expires_in' => 28800, 'user' => $this->publicUser($id)]], 201);
    }

    private function login(array $in): never
    {
        $phone = $in['phone'] ?? null;
        $password = $in['password'] ?? null;
        if (!is_string($phone) || !preg_match('/^\+2519\d{8}$/', $phone)) {
            throw new ApiError(401, 'invalid_credentials', 'Phone number or password is incorrect.');
        }
        $st = $this->db->prepare('SELECT user_id, password_hash, role, is_active FROM users WHERE phone = ?');
        $st->execute([$phone]); $user = $st->fetch();
        if (!$user || !$user['is_active'] || !is_string($password) || !password_verify($password, $user['password_hash'])) {
            throw new ApiError(401, 'invalid_credentials', 'Phone number or password is incorrect.');
        }
        $id = (int)$user['user_id'];
        $this->send(['data' => ['token' => $this->token($id, $user['role']), 'token_type' => 'Bearer', 'expires_in' => 28800, 'user' => $this->publicUser($id)]]);
    }

    private function profile(string $method, array $in): never
    {
        $u = $this->user(); $id = (int)$u['user_id'];
        if ($method === 'PUT') {
            $allowed = ['full_name', 'phone', 'profile_image', 'language_pref', 'notifications_enabled'];
            $set = []; $values = [];
            foreach ($allowed as $key) if (array_key_exists($key, $in)) {
                $value = $in[$key];
                if ($key === 'full_name') $value = $this->string($in, $key, 1, 120);
                if ($key === 'phone') $value = $this->phone($value);
                if ($key === 'profile_image' && $value !== null && (!is_string($value) || strlen($value) > 500)) $this->invalid($key, 'Must be a URL/string of at most 500 characters or null.');
                if ($key === 'language_pref' && !in_array($value, ['en', 'am'], true)) $this->invalid($key, 'Must be en or am.');
                if ($key === 'notifications_enabled' && !is_bool($value) && !in_array($value, [0, 1], true)) $this->invalid($key, 'Must be a boolean.');
                $set[] = "$key = ?"; $values[] = $value;
            }
            if ($set) { $values[] = $id; $this->db->prepare('UPDATE users SET ' . implode(', ', $set) . ' WHERE user_id = ?')->execute($values); }
        }
        $this->send(['data' => $this->publicUser($id)]);
    }

    private function listStations(bool $admin): never
    {
        [$limit, $offset, $page, $perPage] = $this->paging(); $where = $admin ? '1=1' : 'is_active = 1'; $params = [];
        if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $where .= ' AND (station_name LIKE ? OR station_name_am LIKE ?)'; $params = ["%$q%", "%$q%"] ; }
        $total = $this->count("SELECT COUNT(*) FROM stations WHERE $where", $params);
        $st = $this->db->prepare("SELECT station_id, station_name, station_name_am, description, description_am, latitude, longitude, station_type, is_active FROM stations WHERE $where ORDER BY station_name LIMIT $limit OFFSET $offset"); $st->execute($params);
        $this->listResponse($st->fetchAll(), $total, $page, $perPage);
    }

    private function station(int $id, bool $admin): never
    {
        $sql = 'SELECT station_id, station_name, station_name_am, description, description_am, latitude, longitude, station_type, is_active FROM stations WHERE station_id = ?' . ($admin ? '' : ' AND is_active = 1');
        $st = $this->db->prepare($sql); $st->execute([$id]); $row = $st->fetch();
        if (!$row) throw new ApiError(404, 'not_found', 'Station was not found.');
        $this->send(['data' => $row]);
    }

    private function listTypes(bool $admin): never
    {
        $st = $this->db->query('SELECT type_id, type_name, type_name_am, description, description_am, is_active FROM transport_types' . ($admin ? '' : ' WHERE is_active = 1') . ' ORDER BY type_name');
        $this->send(['data' => $st->fetchAll(), 'meta' => ['count' => $st->rowCount()]]);
    }

    private function listRoutes(bool $admin): never
    {
        [$limit, $offset, $page, $perPage] = $this->paging(); $filters = [$admin ? '1=1' : 'r.is_active = 1']; $params = [];
        foreach (['type_id' => 'r.type_id', 'from_station_id' => 'r.start_station_id', 'to_station_id' => 'r.end_station_id'] as $key => $col) if (isset($_GET[$key]) && ctype_digit((string)$_GET[$key])) { $filters[] = "$col = ?"; $params[] = (int)$_GET[$key]; }
        if (($q = trim((string)($_GET['q'] ?? ''))) !== '') { $filters[] = '(r.route_name LIKE ? OR r.route_name_am LIKE ?)'; $params[] = "%$q%"; $params[] = "%$q%"; }
        $where = implode(' AND ', $filters);
        $total = $this->count("SELECT COUNT(*) FROM routes r WHERE $where", $params);
        $sql = "SELECT r.route_id, r.route_name, r.route_name_am, r.fare, r.description, r.description_am, r.is_active, t.type_id, t.type_name, t.type_name_am, s.station_id start_id, s.station_name start_name, s.station_name_am start_name_am, e.station_id end_id, e.station_name end_name, e.station_name_am end_name_am FROM routes r JOIN transport_types t ON t.type_id=r.type_id JOIN stations s ON s.station_id=r.start_station_id JOIN stations e ON e.station_id=r.end_station_id WHERE $where ORDER BY r.route_name LIMIT $limit OFFSET $offset";
        $st = $this->db->prepare($sql); $st->execute($params); $rows = array_map(fn($r) => $this->formatRoute($r), $st->fetchAll());
        $this->listResponse($rows, $total, $page, $perPage);
    }

    private function route(int $id, bool $admin): never
    {
        $sql = 'SELECT r.route_id, r.route_name, r.route_name_am, r.fare, r.description, r.description_am, r.is_active, t.type_id, t.type_name, t.type_name_am, s.station_id start_id, s.station_name start_name, s.station_name_am start_name_am, e.station_id end_id, e.station_name end_name, e.station_name_am end_name_am FROM routes r JOIN transport_types t ON t.type_id=r.type_id JOIN stations s ON s.station_id=r.start_station_id JOIN stations e ON e.station_id=r.end_station_id WHERE r.route_id=?' . ($admin ? '' : ' AND r.is_active=1');
        $st = $this->db->prepare($sql); $st->execute([$id]); $r = $st->fetch();
        if (!$r) throw new ApiError(404, 'not_found', 'Route was not found.');
        $data = $this->formatRoute($r); $data['stops'] = $this->children($id, 'stops'); $data['points'] = $this->children($id, 'points');
        $this->send(['data' => $data]);
    }

    private function routeChildren(int $id, string $kind): never
    {
        $st = $this->db->prepare('SELECT route_id FROM routes WHERE route_id = ? AND is_active = 1'); $st->execute([$id]);
        if (!$st->fetch()) throw new ApiError(404, 'not_found', 'Route was not found.');
        $this->send(['data' => $this->children($id, $kind)]);
    }

    private function children(int $routeId, string $kind): array
    {
        if ($kind === 'stops') {
            $st = $this->db->prepare('SELECT rs.stop_order, s.station_id, s.station_name, s.station_name_am, s.latitude, s.longitude FROM route_stations rs JOIN stations s ON s.station_id=rs.station_id WHERE rs.route_id=? ORDER BY rs.stop_order');
            $st->execute([$routeId]); return $st->fetchAll();
        }
        $st = $this->db->prepare('SELECT point_order, latitude, longitude FROM route_points WHERE route_id=? ORDER BY point_order');
        $st->execute([$routeId]); return $st->fetchAll();
    }

    private function guides(bool $admin): never
    {
        $st = $this->db->query('SELECT guide_id, title, title_am, content, content_am, display_order, is_active FROM help_guides' . ($admin ? '' : ' WHERE is_active=1') . ' ORDER BY display_order');
        $this->send(['data' => $st->fetchAll()]);
    }

    private function notifications(int $userId): never
    {
        $st = $this->db->prepare('SELECT notification_id, user_id, title, title_am, message, message_am, created_at FROM notifications WHERE user_id IS NULL OR user_id=? ORDER BY created_at DESC');
        $st->execute([$userId]); $this->send(['data' => $st->fetchAll()]);
    }

    private function savedRoutes(string $method, array $in): never
    {
        $u = $this->user(); $uid = (int)$u['user_id'];
        if ($method === 'POST') {
            $rid = filter_var($in['route_id'] ?? null, FILTER_VALIDATE_INT);
            if (!$rid || $rid < 1) $this->invalid('route_id', 'Must be a positive integer.');
            $st = $this->db->prepare('SELECT route_id FROM routes WHERE route_id=? AND is_active=1'); $st->execute([$rid]);
            if (!$st->fetch()) throw new ApiError(404, 'not_found', 'Route was not found.');
            try { $this->db->prepare('INSERT INTO saved_routes (user_id, route_id) VALUES (?, ?)')->execute([$uid, $rid]); }
            catch (PDOException $e) { if ($e->getCode() === '23000') throw new ApiError(409, 'already_saved', 'This route is already saved.'); throw $e; }
            $this->send(['data' => ['route_id' => $rid, 'saved_at' => date(DATE_ATOM)]], 201);
        }
        $st = $this->db->prepare('SELECT sr.route_id, sr.saved_at, r.route_name, r.route_name_am, r.fare FROM saved_routes sr JOIN routes r ON r.route_id=sr.route_id WHERE sr.user_id=? ORDER BY sr.saved_at DESC');
        $st->execute([$uid]); $this->send(['data' => $st->fetchAll()]);
    }

    private function unsave(int $routeId): never
    {
        $u = $this->user(); $this->db->prepare('DELETE FROM saved_routes WHERE user_id=? AND route_id=?')->execute([(int)$u['user_id'], $routeId]); $this->send(null, 204);
    }

    private function admin(string $method, string $path, array $in): never
    {
        if ($method === 'GET' && $path === 'dashboard') {
            $this->send(['data' => ['stations' => $this->count('SELECT COUNT(*) FROM stations WHERE is_active=1'), 'routes' => $this->count('SELECT COUNT(*) FROM routes WHERE is_active=1'), 'users' => $this->count('SELECT COUNT(*) FROM users WHERE is_active=1')]]);
        }
        if ($path === 'stations' && $method === 'GET') $this->listStations(true);
        if ($path === 'stations' && $method === 'POST') { $this->writeStation($in); }
        if (preg_match('#^stations/(\d+)$#', $path, $m)) {
            $id=(int)$m[1]; if ($method==='GET') $this->station($id,true);
            if ($method==='PUT') $this->writeStation($in,$id);
            if ($method==='PATCH') $this->patchActive('stations','station_id',$id,$in);
        }
        if ($path === 'transport-types' && $method === 'GET') $this->listTypes(true);
        if ($path === 'transport-types' && $method === 'POST') $this->writeType($in);
        if (preg_match('#^transport-types/(\d+)$#', $path, $m)) {
            if ($method==='PUT') $this->writeType($in,(int)$m[1]);
            if ($method==='PATCH') $this->patchActive('transport_types','type_id',(int)$m[1],$in);
        }
        if ($path === 'routes' && $method === 'GET') $this->listRoutes(true);
        if ($path === 'routes' && $method === 'POST') $this->writeRoute($in);
        if (preg_match('#^routes/(\d+)$#', $path, $m)) {
            if ($method==='GET') $this->route((int)$m[1],true);
            if ($method==='PUT') $this->writeRoute($in,(int)$m[1]);
            if ($method==='PATCH') $this->patchActive('routes','route_id',(int)$m[1],$in);
        }
        if ($path === 'help-guides' && $method==='GET') $this->guides(true);
        if ($path === 'help-guides' && $method==='POST') $this->writeGuide($in);
        if (preg_match('#^help-guides/(\d+)$#', $path, $m) && in_array($method,['PUT','PATCH'],true)) $this->writeGuide($in,(int)$m[1],$method==='PATCH');
        if ($path === 'notifications' && $method==='POST') $this->writeNotification($in);
        if ($path === 'users' && $method==='GET') { $st=$this->db->query('SELECT user_id,full_name,phone,role,is_active,created_at FROM users ORDER BY created_at DESC'); $this->send(['data'=>$st->fetchAll()]); }
        if (preg_match('#^users/(\d+)$#',$path,$m) && $method==='PATCH') $this->deactivateUser((int)$m[1],$in);
        throw new ApiError(404,'not_found','The requested admin endpoint was not found.');
    }

    private function writeStation(array $in, ?int $id=null): never
    {
        $data = ['station_name'=>$this->string($in,'station_name',1,150), 'station_name_am'=>$this->optionalString($in,'station_name_am',150), 'description'=>$this->optionalString($in,'description',500), 'description_am'=>$this->optionalString($in,'description_am',500), 'latitude'=>$this->coordinate($in['latitude']??null,-90,90,'latitude'), 'longitude'=>$this->coordinate($in['longitude']??null,-180,180,'longitude'), 'station_type'=>$this->string($in,'station_type',1,50)];
        if ($id) { $this->update('stations','station_id',$id,$data); $this->send(['data'=>['station_id'=>$id]+$data],200); }
        $this->insert('stations',$data); $this->send(['data'=>['station_id'=>(int)$this->db->lastInsertId()]+$data],201);
    }

    private function writeType(array $in, ?int $id=null): never
    {
        $d=['type_name'=>$this->string($in,'type_name',1,80),'type_name_am'=>$this->optionalString($in,'type_name_am',80),'description'=>$this->optionalString($in,'description',500),'description_am'=>$this->optionalString($in,'description_am',500)];
        if($id){$this->update('transport_types','type_id',$id,$d);$this->send(['data'=>['type_id'=>$id]+$d]);}
        $this->insert('transport_types',$d);$this->send(['data'=>['type_id'=>(int)$this->db->lastInsertId()]+$d],201);
    }

    private function writeRoute(array $in, ?int $id=null): never
    {
        $created = $id === null;
        $d=['type_id'=>$this->positiveInt($in,'type_id'),'start_station_id'=>$this->positiveInt($in,'start_station_id'),'end_station_id'=>$this->positiveInt($in,'end_station_id'),'route_name'=>$this->string($in,'route_name',1,150),'route_name_am'=>$this->optionalString($in,'route_name_am',150),'fare'=>$this->fare($in['fare']??null),'description'=>$this->optionalString($in,'description',1000),'description_am'=>$this->optionalString($in,'description_am',1000)];
        $this->db->beginTransaction();
        try {
            if($id)$this->update('routes','route_id',$id,$d); else { $this->insert('routes',$d); $id=(int)$this->db->lastInsertId(); }
            foreach(['stops','points'] as $kind) if(array_key_exists($kind,$in)) $this->replaceChildren($id,$kind,$in[$kind]);
            $this->db->commit();
        } catch(Throwable $e) { if($this->db->inTransaction())$this->db->rollBack(); throw $e; }
        $this->send(['data'=>['route_id'=>$id]+$d],$created ? 201 : 200);
    }

    private function replaceChildren(int $id,string $kind,mixed $items): void
    {
        if(!is_array($items)||!array_is_list($items))$this->invalid($kind,'Must be an array.');
        $table=$kind==='stops'?'route_stations':'route_points';$this->db->prepare("DELETE FROM $table WHERE route_id=?")->execute([$id]);
        foreach($items as $index=>$item){if(!is_array($item))$this->invalid($kind,"Item $index must be an object.");
            if($kind==='stops'){$station=$this->positiveInt($item,'station_id');$order=$this->positiveInt($item,'stop_order');$this->db->prepare('INSERT INTO route_stations(route_id,station_id,stop_order) VALUES(?,?,?)')->execute([$id,$station,$order]);}
            else{$lat=$this->coordinate($item['latitude']??null,-90,90,'latitude');$lon=$this->coordinate($item['longitude']??null,-180,180,'longitude');$order=$this->positiveInt($item,'point_order');$this->db->prepare('INSERT INTO route_points(route_id,latitude,longitude,point_order) VALUES(?,?,?,?)')->execute([$id,$lat,$lon,$order]);}
        }
    }

    private function writeGuide(array $in,?int $id=null,bool $patch=false): never
    {
        $keys=['title'=>['title',180],'title_am'=>['title_am',180],'content'=>['content',null],'content_am'=>['content_am',null],'display_order'=>['display_order',null],'is_active'=>['is_active',null]];$d=[];
        foreach($keys as $key=>[$field,$max]){if($patch&&!array_key_exists($key,$in))continue;if($key==='title'||$key==='content')$d[$key]=$this->string($in,$key,1,$max);elseif($key==='title_am'||$key==='content_am'){$v=$in[$key]??null;if($v!==null&&(!is_string($v)||($max!==null&&strlen($v)>$max)))$this->invalid($key,'Invalid string value.');$d[$key]=$v;}elseif($key==='display_order')$d[$key]=$this->positiveOrZero($in[$key]??null,$key);else $d[$key]=$this->bool($in[$key]??null,$key);}
        if($patch&&!$d)$this->invalid('body','Provide at least one guide field to update.');
        if($id){$this->update('help_guides','guide_id',$id,$d);$this->send(['data'=>['guide_id'=>$id]+$d]);}
        $this->insert('help_guides',$d);$this->send(['data'=>['guide_id'=>(int)$this->db->lastInsertId()]+$d],201);
    }

    private function writeNotification(array $in): never
    {
        $d=['title'=>$this->string($in,'title',1,180),'title_am'=>$this->optionalString($in,'title_am',180),'message'=>$this->string($in,'message',1,null),'message_am'=>$in['message_am']??null];if($d['message_am']!==null&&!is_string($d['message_am']))$this->invalid('message_am','Must be a string or null.');$this->insert('notifications',$d);$this->send(['data'=>['notification_id'=>(int)$this->db->lastInsertId()]+$d],201);
    }

    private function patchActive(string $table,string $key,int $id,array $in): never
    {
        if(!array_key_exists('is_active',$in))$this->invalid('is_active','This field is required.');$active=$this->bool($in['is_active'],'is_active');
        $st=$this->db->prepare("UPDATE $table SET is_active=? WHERE $key=?");$st->execute([$active,$id]);if(!$st->rowCount()){$check=$this->db->prepare("SELECT $key FROM $table WHERE $key=?");$check->execute([$id]);if(!$check->fetch())throw new ApiError(404,'not_found','Record was not found.');}
        $this->send(['data'=>[$key=>$id,'is_active'=>$active]]);
    }

    private function deactivateUser(int $id,array $in): never
    {
        if(($in['is_active']??null)!==false && ($in['is_active']??null)!==0)$this->invalid('is_active','Only deactivation is supported.');
        $this->db->prepare("UPDATE users SET is_active=0 WHERE user_id=?")->execute([$id]);$check=$this->db->prepare('SELECT user_id FROM users WHERE user_id=?');$check->execute([$id]);if(!$check->fetch())throw new ApiError(404,'not_found','User was not found.');$this->send(['data'=>['user_id'=>$id,'is_active'=>false]]);
    }

    private function insert(string $table,array $data): void
    {
        $cols=array_keys($data);$sql='INSERT INTO '.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')';$this->db->prepare($sql)->execute(array_values($data));
    }
    private function update(string $table,string $key,int $id,array $data): void
    {
        $sets=array_map(fn($k)=>"$k = ?",array_keys($data));$st=$this->db->prepare('UPDATE '.$table.' SET '.implode(',',$sets).' WHERE '.$key.'=?');$st->execute([...array_values($data),$id]);if(!$st->rowCount()){$q=$this->db->prepare("SELECT $key FROM $table WHERE $key=?");$q->execute([$id]);if(!$q->fetch())throw new ApiError(404,'not_found','Record was not found.');}
    }

    private function user(bool $admin=false): array
    {
        $header=$_SERVER['HTTP_AUTHORIZATION']??'';if(!preg_match('/^Bearer\s+(.+)$/i',$header,$m))throw new ApiError(401,'unauthorized','A bearer token is required.');
        $claims=$this->verifyToken($m[1]);$st=$this->db->prepare('SELECT user_id,role,is_active FROM users WHERE user_id=?');$st->execute([$claims['sub']]);$user=$st->fetch();
        if(!$user||!$user['is_active'])throw new ApiError(401,'unauthorized','The account is inactive or no longer exists.');
        if($admin&&$user['role']!=='admin')throw new ApiError(403,'forbidden','Administrator access is required.');return $user;
    }

    private function token(int $id,string $role): string
    {
        $secret=getenv('JWT_SECRET')?:'';if(strlen($secret)<32)throw new ApiError(500,'server_configuration_error','JWT_SECRET must contain at least 32 characters.');
        $b=fn(string $s)=>rtrim(strtr(base64_encode($s),'+/','-_'),'=');$now=time();$header=$b(json_encode(['alg'=>'HS256','typ'=>'JWT']));$payload=$b(json_encode(['sub'=>$id,'role'=>$role,'iat'=>$now,'exp'=>$now+28800]));$input="$header.$payload";return $input.'.'.$b(hash_hmac('sha256',$input,$secret,true));
    }

    private function verifyToken(string $token): array
    {
        $secret=getenv('JWT_SECRET')?:'';$parts=explode('.',$token);if(strlen($secret)<32||count($parts)!==3)throw new ApiError(401,'unauthorized','The bearer token is invalid.');
        $b=fn(string $s)=>base64_decode(strtr($s,'-_','+/').str_repeat('=',(4-strlen($s)%4)%4),true);$expected=rtrim(strtr(base64_encode(hash_hmac('sha256',$parts[0].'.'.$parts[1],$secret,true)),'+/','-_'),'=');
        if(!hash_equals($expected,$parts[2]))throw new ApiError(401,'unauthorized','The bearer token is invalid.');$claims=json_decode((string)$b($parts[1]),true);
        if(!is_array($claims)||!isset($claims['sub'],$claims['exp'])||!is_numeric($claims['sub'])||$claims['exp']<time())throw new ApiError(401,'unauthorized','The bearer token is invalid or expired.');return $claims;
    }

    private function publicUser(int $id): array
    {
        $st=$this->db->prepare('SELECT user_id,full_name,phone,role,profile_image,language_pref,notifications_enabled FROM users WHERE user_id=?');$st->execute([$id]);$u=$st->fetch();if(!$u)throw new ApiError(404,'not_found','User was not found.');return $u;
    }
    private function formatRoute(array $r): array
    {
        return ['route_id'=>(int)$r['route_id'],'route_name'=>$r['route_name'],'route_name_am'=>$r['route_name_am'],'fare'=>number_format((float)$r['fare'],2,'.',''),'description'=>$r['description'],'description_am'=>$r['description_am'],'is_active'=>(bool)$r['is_active'],'transport_type'=>['type_id'=>(int)$r['type_id'],'type_name'=>$r['type_name'],'type_name_am'=>$r['type_name_am']],'start_station'=>['station_id'=>(int)$r['start_id'],'station_name'=>$r['start_name'],'station_name_am'=>$r['start_name_am']],'end_station'=>['station_id'=>(int)$r['end_id'],'station_name'=>$r['end_name'],'station_name_am'=>$r['end_name_am']]];
    }
    private function paging(): array
    {
        $page=max(1,(int)($_GET['page']??1));$per=min(100,max(1,(int)($_GET['per_page']??20)));return [$per,($page-1)*$per,$page,$per];
    }
    private function count(string $sql,array $params=[]): int { $st=$this->db->prepare($sql);$st->execute($params);return (int)$st->fetchColumn(); }
    private function listResponse(array $rows,int $total,int $page,int $per): never { $this->send(['data'=>$rows,'meta'=>['page'=>$page,'per_page'=>$per,'total'=>$total]]); }
    private function string(array $in,string $key,int $min=0,?int $max=null): string { $v=$in[$key]??null;if(!is_string($v)||strlen(trim($v))<$min||($max!==null&&strlen($v)>$max))$this->invalid($key,'Invalid string length.');return trim($v); }
    private function optionalString(array $in,string $key,int $max): ?string { if(!isset($in[$key]))return null;if(!is_string($in[$key])||strlen($in[$key])>$max)$this->invalid($key,'Must be a string of at most '.$max.' characters.');return trim($in[$key]); }
    private function phone(mixed $v): string { if(!is_string($v)||!preg_match('/^\+2519\d{8}$/',$v))$this->invalid('phone','Must use +2519XXXXXXXX format.');return $v; }
    private function positiveInt(array $in,string $key): int { $v=filter_var($in[$key]??null,FILTER_VALIDATE_INT);if(!$v||$v<1)$this->invalid($key,'Must be a positive integer.');return (int)$v; }
    private function positiveOrZero(mixed $v,string $key): int { $n=filter_var($v,FILTER_VALIDATE_INT);if($n===false||$n<0)$this->invalid($key,'Must be a non-negative integer.');return (int)$n; }
    private function coordinate(mixed $v,float $min,float $max,string $key): float { if(!is_numeric($v)||(float)$v<$min||(float)$v>$max)$this->invalid($key,"Must be between $min and $max.");return (float)$v; }
    private function fare(mixed $v): string { if(!is_numeric($v)||(float)$v<0||!preg_match('/^\d{1,8}(\.\d{1,2})?$/',(string)$v))$this->invalid('fare','Must be a non-negative amount with at most two decimal places.');return number_format((float)$v,2,'.',''); }
    private function bool(mixed $v,string $key): bool { if(!is_bool($v)&&!in_array($v,[0,1],true))$this->invalid($key,'Must be a boolean.');return (bool)$v; }
    private function invalid(string $key,string $message): never { throw new ApiError(422,'validation_error','One or more fields are invalid.',['fields'=>[$key=>$message]]); }
    private function send(mixed $body,int $status=200): never { http_response_code($status);if($status!==204){header('Content-Type: application/json; charset=utf-8');echo json_encode($body,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);}exit; }
    private function error(int $status,string $code,string $message,array $details=[]): never { $this->send(['error'=>array_filter(['code'=>$code,'message'=>$message,'details'=>$details?:null],fn($v)=>$v!==null)],$status); }
}

final class ApiError extends \RuntimeException
{
    public function __construct(public int $status,public string $errorCode,string $message,public array $details=[]) { parent::__construct($message); }
}
