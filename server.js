import express from 'express';
import session from 'express-session';
import bcrypt from 'bcryptjs';
import multer from 'multer';
import crypto from 'crypto';
import path from 'path';
import fs from 'fs';
import { fileURLToPath } from 'url';
import { store, getHighestBidForProduct, getCategoryName } from './data/store.js';

const AUTH_SECRET = process.env.SESSION_SECRET || 'bidding-and-auction-secret-key';
const USER_COOKIE_NAME = 'auction_user_token';
const ADMIN_COOKIE_NAME = 'auction_admin_token';

function signAuthToken(payload) {
  const data = { ...payload, exp: Date.now() + 7 * 24 * 60 * 60 * 1000 };
  const encoded = Buffer.from(JSON.stringify(data), 'utf8').toString('base64url');
  const sig = crypto.createHmac('sha256', AUTH_SECRET).update(encoded).digest('base64url');
  return `${encoded}.${sig}`;
}

function verifyAuthToken(token) {
  if (!token || typeof token !== 'string' || !token.includes('.')) return null;
  const parts = token.split('.');
  if (parts.length !== 2) return null;
  const [encoded, sig] = parts;
  const expectedSig = crypto.createHmac('sha256', AUTH_SECRET).update(encoded).digest('base64url');
  const sigBuf = Buffer.from(sig);
  const expBuf = Buffer.from(expectedSig);
  if (sigBuf.length !== expBuf.length || !crypto.timingSafeEqual(sigBuf, expBuf)) return null;
  try {
    const parsed = JSON.parse(Buffer.from(encoded, 'base64url').toString('utf8'));
    if (!parsed || !parsed.exp || Date.now() > parsed.exp) return null;
    return parsed;
  } catch {
    return null;
  }
}

function parseCookies(req) {
  const header = req.headers.cookie || '';
  const out = {};
  header.split(';').forEach((part) => {
    const idx = part.indexOf('=');
    if (idx === -1) return;
    const key = part.slice(0, idx).trim();
    const val = part.slice(idx + 1).trim();
    if (key) out[key] = decodeURIComponent(val);
  });
  return out;
}

function setAuthCookie(req, res, name, token) {
  const isHttps = req.secure || (req.get('x-forwarded-proto') || '').includes('https');
  const opts = {
    path: '/',
    maxAge: 7 * 24 * 60 * 60 * 1000,
    sameSite: isHttps ? 'none' : 'lax',
    secure: isHttps,
    ...(isHttps ? { partitioned: true } : {}),
  };
  const flagName = name === ADMIN_COOKIE_NAME ? 'auction_a_ck' : 'auction_u_ck';
  res.cookie(name, token, { ...opts, httpOnly: true });
  res.cookie(flagName, '1', { ...opts, httpOnly: false });
}

function clearAuthCookie(req, res, name) {
  const isHttps = req.secure || (req.get('x-forwarded-proto') || '').includes('https');
  const opts = {
    path: '/',
    sameSite: isHttps ? 'none' : 'lax',
    secure: isHttps,
    ...(isHttps ? { partitioned: true } : {}),
  };
  const flagName = name === ADMIN_COOKIE_NAME ? 'auction_a_ck' : 'auction_u_ck';
  res.clearCookie(name, { ...opts, httpOnly: true });
  res.clearCookie(flagName, { ...opts, httpOnly: false });
}

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = process.env.PORT || 3000;

// Ensure upload directories exist
const productUploadDir = path.join(__dirname, 'backend', 'products');
const passportUploadDir = path.join(__dirname, 'backend', 'passport');
fs.mkdirSync(productUploadDir, { recursive: true });
fs.mkdirSync(passportUploadDir, { recursive: true });

// Multer storage configurations
const productUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => cb(null, productUploadDir),
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase() || '.jpg';
      cb(null, `prod_${Date.now()}_${Math.random().toString(36).slice(2, 8)}${ext}`);
    },
  }),
});

const passportUpload = multer({
  storage: multer.diskStorage({
    destination: (_req, _file, cb) => cb(null, passportUploadDir),
    filename: (_req, file, cb) => {
      const ext = path.extname(file.originalname).toLowerCase() || '.jpg';
      cb(null, `admin_${Date.now()}${ext}`);
    },
  }),
});

// View engine & middleware
app.set('trust proxy', 1);
app.set('view engine', 'ejs');
app.set('views', path.join(__dirname, 'views'));
app.use(express.urlencoded({ extended: true }));
app.use(express.json());
app.use(
  session({
    secret: process.env.SESSION_SECRET || 'bidding-and-auction-secret-key',
    resave: false,
    saveUninitialized: false,
    proxy: true,
    cookie: { httpOnly: true, sameSite: 'lax' },
  })
);
app.use((req, _res, next) => {
  if (req.session && (req.secure || req.get('x-forwarded-proto') === 'https')) {
    req.session.cookie.secure = true;
    req.session.cookie.sameSite = 'none';
    req.session.cookie.partitioned = true;
  }
  next();
});

// Static assets preserving exact relative paths from original PHP app
app.use('/css', express.static(path.join(__dirname, 'css')));
app.use('/fonts', express.static(path.join(__dirname, 'fonts')));
app.use('/images', express.static(path.join(__dirname, 'images')));
app.use('/iziToast', express.static(path.join(__dirname, 'iziToast')));
app.use('/js', express.static(path.join(__dirname, 'js')));
app.use('/vendors', express.static(path.join(__dirname, 'vendors')));
app.use('/backend/products', express.static(productUploadDir));
app.use('/backend/passport', express.static(passportUploadDir));

// Auth middlewares
function getCurrentAdmin(req) {
  let email = req.session?.adminEmail || null;
  if (!email) {
    const cookies = parseCookies(req);
    const cookiePayload = verifyAuthToken(cookies[ADMIN_COOKIE_NAME]);
    if (cookiePayload && cookiePayload.role === 'admin') {
      email = cookiePayload.email;
    }
  }
  if (!email) {
    const token = req.get('x-auction-admin-token') || req.query._at || req.body?._at;
    const tokenPayload = verifyAuthToken(token);
    if (tokenPayload && tokenPayload.role === 'admin') {
      email = tokenPayload.email;
    }
  }
  if (!email) return null;
  const admin = store.admins.find(
    (a) => a.email.toLowerCase() === String(email).toLowerCase() || a.username.toLowerCase() === String(email).toLowerCase()
  );
  if (admin && req.session) {
    req.session.adminEmail = admin.email;
  }
  return admin || null;
}

function requireAdmin(req, res, next) {
  const admin = getCurrentAdmin(req);
  if (!admin) {
    if (req.session) req.session.adminEmail = null;
    return res.redirect('/backend/login.php');
  }
  req.admin = admin;
  next();
}

function getCurrentUser(req) {
  let email = req.session?.userEmail || null;
  if (!email) {
    const cookies = parseCookies(req);
    const cookiePayload = verifyAuthToken(cookies[USER_COOKIE_NAME]);
    if (cookiePayload && cookiePayload.role === 'user') {
      email = cookiePayload.email;
    }
  }
  if (!email) {
    const token = req.get('x-auction-user-token') || req.query._ut || req.body?._ut;
    const tokenPayload = verifyAuthToken(token);
    if (tokenPayload && tokenPayload.role === 'user') {
      email = tokenPayload.email;
    }
  }
  if (!email) return null;
  const user = store.users.find((u) => u.email.toLowerCase() === String(email).toLowerCase()) || null;
  if (user && req.session) {
    req.session.userEmail = user.email;
  }
  return user;
}

function formatMoney(val) {
  return Number(val || 0).toLocaleString('en-US', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
}

function formatWhole(val) {
  return Number(val || 0).toLocaleString('en-US');
}

function formatMonthYear(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  return d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
}

// Root redirects
app.get(['/', '/index.html', '/index.php'], (_req, res) => {
  res.redirect('/login.php');
});

// ========================
// USER AUTHENTICATION
// ========================
app.get(['/login.php', '/login'], (req, res) => {
  const nextUrl = typeof req.query.next === 'string' && req.query.next.startsWith('/users/') ? req.query.next : '';
  res.render('login', { msg: req.query.msg || null, nextUrl });
});

app.post(['/login.php', '/login'], (req, res) => {
  const email = (req.body.email || '').trim();
  const password = (req.body.password || '').trim();
  const nextRaw = typeof req.body.next === 'string' ? req.body.next.trim() : '';
  const safeNext = nextRaw.startsWith('/users/') && !nextRaw.startsWith('//') ? nextRaw : '/users/dashboard.php';

  const user = store.users.find((u) => u.email.toLowerCase() === email.toLowerCase());
  if (user && bcrypt.compareSync(password, user.passwordHash)) {
    const token = signAuthToken({ role: 'user', email: user.email });
    req.session.userEmail = user.email;
    setAuthCookie(req, res, USER_COOKIE_NAME, token);
    const sep = safeNext.includes('?') ? '&' : '?';
    return req.session.save(() => res.redirect(`${safeNext}${sep}_ut=${encodeURIComponent(token)}`));
  }
  const errQuery = nextRaw ? `?msg=error&next=${encodeURIComponent(safeNext)}` : '?msg=error';
  return res.redirect(`/login.php${errQuery}`);
});

app.get(['/signup.php', '/signup'], (req, res) => {
  res.render('signup', { msg: req.query.msg || null });
});

app.post(['/signup.php', '/signup'], (req, res) => {
  const fullname = (req.body.fullname || '').trim();
  const email = (req.body.email || '').trim();
  const phone = (req.body.phone || '').trim();
  const username = (req.body.username || '').trim();
  const password = (req.body.password || '').trim();
  const confirmPassword = (req.body.confirm_password || '').trim();

  if (!fullname || !email || !phone || !username || !password) {
    return res.redirect('/signup.php?msg=missing_fields');
  }

  if (password !== confirmPassword) {
    return res.redirect('/signup.php?msg=password_mismatch');
  }

  const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  if (!emailRegex.test(email)) {
    return res.redirect('/signup.php?msg=invalid_email');
  }

  const existing = store.users.find((u) => u.email.toLowerCase() === email.toLowerCase());
  if (existing) {
    return res.redirect('/signup.php?msg=exists');
  }

  const passwordHash = bcrypt.hashSync(password, 10);
  store.users.push({
    id: store.nextIds.user++,
    fullname,
    email,
    phone,
    username,
    passwordHash,
    createdAt: new Date().toISOString(),
  });

  return res.redirect('/login.php?msg=success');
});

// ========================
// USER PORTAL
// ========================
app.get(['/users', '/users/', '/users/dashboard.php'], (req, res) => {
  const now = Date.now();
  const activeProducts = store.products
    .filter((p) => new Date(p.deadline).getTime() > now)
    .sort((a, b) => b.id - a.id)
    .map((p) => {
      const highest = getHighestBidForProduct(p.id);
      const displayPrice = highest ? highest.bid_price : p.price;
      return {
        ...p,
        category_name: getCategoryName(p.category_id),
        display_price: displayPrice,
      };
    });

  res.render('users/dashboard', {
    products: activeProducts,
    user: getCurrentUser(req),
    msg: req.query.msg || null,
    bidAmount: req.query.bid || null,
    formatMoney,
  });
});

app.get('/users/products.php', (req, res) => {
  const user = getCurrentUser(req);
  if (!user) {
    return res.redirect('/login.php?msg=auth_required&next=%2Fusers%2Fproducts.php');
  }

  // Products where current user holds the highest bid
  const winningBids = [...store.products]
    .sort((a, b) => b.id - a.id)
    .map((p) => {
      const highest = getHighestBidForProduct(p.id);
      if (highest && highest.email.toLowerCase() === user.email.toLowerCase()) {
        return {
          id: p.id,
          product: p.product,
          current_price: highest.bid_price,
        };
      }
      return null;
    })
    .filter(Boolean);

  res.render('users/products', {
    bids: winningBids,
    user,
    formatMoney,
  });
});

app.get('/users/place_bid.php', (req, res) => {
  const productId = parseInt(req.query.id, 10);
  if (!productId) {
    return res.redirect('/users/dashboard.php');
  }
  const product = store.products.find((p) => p.id === productId);
  if (!product) {
    return res.redirect('/users/dashboard.php');
  }

  const user = getCurrentUser(req);
  const highest = getHighestBidForProduct(productId);
  const highestBid = highest ? highest.bid_price : product.price;

  res.render('users/place_bid', {
    product,
    highestBid,
    fullname: user ? user.fullname : 'Guest',
    email: user ? user.email : 'Not available',
    phone: user ? user.phone : 'Not available',
    msg: req.query.msg || null,
    minBid: req.query.min || null,
    formatMoney,
  });
});

app.post('/users/place_bid.php', (req, res) => {
  const productId = parseInt(req.body.product_id || req.query.id, 10);
  const product = store.products.find((p) => p.id === productId);
  if (!product) {
    return res.redirect('/users/dashboard.php');
  }

  const bidPrice = parseFloat(req.body.bid_price);
  const user = getCurrentUser(req);
  const fullname = (req.body.fullname || (user && user.fullname) || 'Guest').trim();
  const email = (req.body.email || (user && user.email) || 'Not available').trim();
  const phone = (req.body.phone || (user && user.phone) || 'Not available').trim();

  const highest = getHighestBidForProduct(productId);
  const currentPrice = highest ? highest.bid_price : product.price;

  if (!Number.isFinite(bidPrice) || bidPrice <= currentPrice) {
    return res.redirect(
      `/users/place_bid.php?id=${productId}&msg=bid_too_low&min=${encodeURIComponent(currentPrice)}`
    );
  }

  store.bids.push({
    id: store.nextIds.bid++,
    product_id: productId,
    product_name: product.product,
    current_price: currentPrice,
    bid_price: bidPrice,
    fullname,
    email,
    phone,
    created_at: new Date().toISOString(),
  });

  return res.redirect(`/users/dashboard.php?msg=bid_success&bid=${encodeURIComponent(bidPrice)}`);
});

app.get('/users/logout.php', (req, res) => {
  if (req.session) req.session.userEmail = null;
  clearAuthCookie(req, res, USER_COOKIE_NAME);
  res.redirect('/login.php?logged_out=1');
});

// ========================
// ADMIN BACKEND
// ========================
app.get(['/backend', '/backend/', '/backend/index.php'], (_req, res) => {
  res.redirect('/backend/login.php');
});

app.get('/backend/login.php', (req, res) => {
  res.render('backend/login', { msg: req.query.msg || null });
});

app.post('/backend/login.php', (req, res) => {
  const identifier = (req.body.username || req.body.email || '').trim().toLowerCase();
  const password = (req.body.password || '').trim();

  const admin = store.admins.find(
    (a) => a.username.toLowerCase() === identifier || a.email.toLowerCase() === identifier
  );
  if (admin && bcrypt.compareSync(password, admin.passwordHash)) {
    const token = signAuthToken({ role: 'admin', email: admin.email });
    req.session.adminEmail = admin.email;
    setAuthCookie(req, res, ADMIN_COOKIE_NAME, token);
    return req.session.save(() => res.redirect(`/backend/dashboard.php?_at=${encodeURIComponent(token)}`));
  }
  return res.redirect('/backend/login.php?msg=error');
});

app.get('/backend/logout.php', (req, res) => {
  if (req.session) req.session.adminEmail = null;
  clearAuthCookie(req, res, ADMIN_COOKIE_NAME);
  res.redirect('/backend/login.php?logged_out=1');
});

app.get('/backend/dashboard.php', requireAdmin, (req, res) => {
  const sortedBids = [...store.bids].sort((a, b) => b.bid_price - a.bid_price);
  const topBid = sortedBids[0] || null;
  const highestBid = topBid ? `₦${formatWhole(topBid.bid_price)}` : '0';
  const bidDate = topBid ? formatMonthYear(topBid.created_at) : '';
  const adminPpic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';

  res.render('backend/dashboard', {
    admin: req.admin,
    adminPpic,
    highestBid,
    bidDate,
    totalUsers: store.users.length,
    totalCategories: store.categories.length,
    totalProducts: store.products.length,
  });
});

app.get('/backend/categories.php', requireAdmin, (req, res) => {
  const adminPpic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';
  res.render('backend/categories', {
    admin: req.admin,
    adminPpic,
    categories: store.categories,
    msg: req.query.msg || null,
  });
});

app.post('/backend/categories.php', requireAdmin, (req, res) => {
  const name = (req.body.name || '').trim();
  if (!name) {
    return res.redirect('/backend/categories.php?msg=error');
  }
  const exists = store.categories.some((c) => c.name.toLowerCase() === name.toLowerCase());
  if (exists) {
    return res.redirect('/backend/categories.php?msg=exists');
  }
  store.categories.push({
    id: store.nextIds.category++,
    name,
    createdAt: new Date().toISOString(),
  });
  return res.redirect('/backend/categories.php?msg=success');
});

app.get('/backend/delete_category.php', requireAdmin, (req, res) => {
  const id = parseInt(req.query.id, 10);
  const index = store.categories.findIndex((c) => c.id === id);
  if (index === -1) {
    return res.redirect('/backend/categories.php?msg=notfound');
  }
  store.categories.splice(index, 1);
  return res.redirect('/backend/categories.php?msg=deleted');
});

app.get('/backend/products.php', requireAdmin, (req, res) => {
  const now = Date.now();
  const activeProducts = store.products
    .filter((p) => new Date(p.deadline).getTime() > now)
    .sort((a, b) => b.id - a.id);
  const adminPpic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';

  res.render('backend/products', {
    admin: req.admin,
    adminPpic,
    categories: store.categories,
    products: activeProducts,
    msg: req.query.msg || null,
    formatWhole,
  });
});

app.post(
  '/backend/products.php',
  requireAdmin,
  productUpload.single('product_image'),
  (req, res) => {
    const productName = (req.body.product_name || '').trim();
    const description = (req.body.description || '').trim();
    const price = parseFloat(req.body.price);
    const deadlineRaw = req.body.deadline || '';
    const categoryId = parseInt(req.body.category_id, 10);

    if (!productName || !Number.isFinite(price) || !deadlineRaw || !categoryId) {
      return res.redirect('/backend/products.php?msg=error');
    }

    const exists = store.products.some(
      (p) => p.product.toLowerCase() === productName.toLowerCase()
    );
    if (exists) {
      if (req.file) fs.unlink(req.file.path, () => {});
      return res.redirect('/backend/products.php?msg=exists');
    }

    if (!req.file) {
      return res.redirect('/backend/products.php?msg=image_error');
    }

    const deadlineDate = new Date(deadlineRaw);
    const deadline = Number.isNaN(deadlineDate.getTime())
      ? new Date(Date.now() + 7 * 24 * 60 * 60 * 1000).toISOString()
      : deadlineDate.toISOString();

    store.products.push({
      id: store.nextIds.product++,
      product: productName,
      description,
      price,
      deadline,
      category_id: categoryId,
      image: req.file.filename,
      createdAt: new Date().toISOString(),
    });

    return res.redirect('/backend/products.php?msg=success');
  }
);

app.get('/backend/bidding.php', requireAdmin, (req, res) => {
  const adminPpic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';
  const highestByProduct = [];
  for (const product of store.products) {
    const highest = getHighestBidForProduct(product.id);
    if (highest) {
      highestByProduct.push({
        ...highest,
        deadline: product.deadline,
      });
    }
  }
  highestByProduct.sort((a, b) => b.id - a.id);

  res.render('backend/bidding', {
    admin: req.admin,
    adminPpic,
    bids: highestByProduct,
    formatWhole,
  });
});

app.get('/backend/users.php', requireAdmin, (req, res) => {
  const adminPpic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';
  const usersList = [...store.users].sort((a, b) => b.id - a.id);

  res.render('backend/users', {
    admin: req.admin,
    adminPpic,
    users: usersList,
  });
});

app.get('/backend/profile.php', requireAdmin, (req, res) => {
  const ppic = req.admin.ppic ? `passport/${req.admin.ppic}` : '../images/faces/face28.png';
  res.render('backend/profile', {
    admin: req.admin,
    ppic,
    msg: req.query.msg || null,
  });
});

app.post('/backend/profile.php', requireAdmin, passportUpload.single('ppic'), (req, res) => {
  const username = (req.body.username || '').trim();
  const email = (req.body.email || '').trim();
  const password = (req.body.password || '').trim();

  if (username) req.admin.username = username;
  if (email) {
    req.admin.email = email;
    req.session.adminEmail = email;
  }
  if (password) {
    req.admin.passwordHash = bcrypt.hashSync(password, 10);
  }
  if (req.file) {
    req.admin.ppic = req.file.filename;
  }

  return res.redirect('/backend/profile.php?msg=updated');
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`Bidding & Auction server running at http://0.0.0.0:${PORT}`);
});
