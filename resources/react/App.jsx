import { lazy, Suspense } from 'react';
import { Routes, Route } from 'react-router';
import Layout from './components/Layout.jsx';
import ServerPage from './components/ServerPage.jsx';
import Fresh from './components/Fresh.jsx';
import Home from './pages/Home.jsx';
import AuthLayout from './pages/auth/AuthLayout.jsx';
import Login from './pages/auth/Login.jsx';
import Register from './pages/auth/Register.jsx';
import ForgotEmail from './pages/auth/ForgotEmail.jsx';
import ForgotCode from './pages/auth/ForgotCode.jsx';
import ForgotReset from './pages/auth/ForgotReset.jsx';
import TwoFactor from './pages/auth/TwoFactor.jsx';

// The shop pages are loaded when they are first opened (lazy), so the first visit downloads only the home page,
// the sign-in pages and what every page shares. Layout's <Suspense> keeps the page's place while one arrives.
const Baskets = lazy(() => import('./pages/Baskets.jsx'));
const Products = lazy(() => import('./pages/Products.jsx'));
const Product = lazy(() => import('./pages/Product.jsx'));
const Cards = lazy(() => import('./pages/Cards.jsx'));
const Checkout = lazy(() => import('./pages/Checkout.jsx'));
const ThankYou = lazy(() => import('./pages/ThankYou.jsx'));
const ReadyMade = lazy(() => import('./pages/ReadyMade.jsx'));
const ReadyMadeShow = lazy(() => import('./pages/ReadyMadeShow.jsx'));
const Orders = lazy(() => import('./pages/account/Orders.jsx'));
const Order = lazy(() => import('./pages/account/Order.jsx'));
const Favorites = lazy(() => import('./pages/account/Favorites.jsx'));
const Occasions = lazy(() => import('./pages/account/Occasions.jsx'));
const Profile = lazy(() => import('./pages/account/Profile.jsx'));
const CardOpen = lazy(() => import('./pages/CardOpen.jsx'));
const GiftRecipient = lazy(() => import('./pages/GiftRecipient.jsx'));

// The admin dashboard is loaded only when an admin opens it (lazy): customers never download its code.
// lazy() wants a module with a default export; Catalogue.jsx has four named ones, so we pick one by name.
const adminPage = (load, name = 'default') => lazy(() => load().then((module) => ({ default: module[name] })));
const AdminLayout = adminPage(() => import('./admin/AdminLayout.jsx'));
const Dashboard = adminPage(() => import('./admin/Dashboard.jsx'));
const AdminOrders = adminPage(() => import('./admin/Orders.jsx'));
const Insights = adminPage(() => import('./admin/Insights.jsx'));
const AdminProducts = adminPage(() => import('./admin/Catalogue.jsx'), 'Products');
const AdminBaskets = adminPage(() => import('./admin/Catalogue.jsx'), 'Baskets');
const ReadyMadeAdmin = adminPage(() => import('./admin/Catalogue.jsx'), 'ReadyMadeAdmin');
const CardsAdmin = adminPage(() => import('./admin/Catalogue.jsx'), 'CardsAdmin');
const Categories = adminPage(() => import('./admin/Categories.jsx'));
const Customers = adminPage(() => import('./admin/Customers.jsx'));
const Subscribers = adminPage(() => import('./admin/Subscribers.jsx'));
const Security = adminPage(() => import('./admin/Security.jsx'));

// Every page of the site: the shop, the customer's account, signing in, the recipient's pages and the admin.
// Any other address is server work (payment, Google login, a download) or unknown: ServerPage hands it to Laravel.
export default function App() {
  return (
    <Routes>
      <Route element={<Layout />}>
        <Route path="/" element={<Home />} />

        {/* building a gift, step by step */}
        <Route path="/baskets" element={<Baskets />} />
        <Route path="/products" element={<Products />} />
        <Route path="/products/:slug" element={<Fresh page={Product} />} />
        <Route path="/ready-made" element={<ReadyMade />} />
        <Route path="/ready-made/:slug" element={<Fresh page={ReadyMadeShow} />} />
        <Route path="/cards" element={<Cards />} />
        <Route path="/checkout" element={<Checkout />} />
        <Route path="/orders/:reference/thank-you" element={<Fresh page={ThankYou} />} />

        {/* the customer's own area (Laravel checks the login first) */}
        <Route path="/my-basket" element={<Orders />} />
        <Route path="/my-basket/:reference" element={<Fresh page={Order} />} />
        <Route path="/favorites" element={<Favorites />} />
        <Route path="/occasions" element={<Occasions />} />
        <Route path="/profile" element={<Profile />} />
      </Route>

      {/* signing in: its own layout, without the navbar */}
      <Route element={<AuthLayout />}>
        <Route path="/login" element={<Login />} />
        <Route path="/register" element={<Register />} />
        <Route path="/forgot-password" element={<ForgotEmail />} />
        <Route path="/forgot-password/code" element={<ForgotCode />} />
        <Route path="/forgot-password/new" element={<ForgotReset />} />
        <Route path="/login/two-factor" element={<TwoFactor />} />
      </Route>

      {/* the recipient's pages, from the QR code and the private link: no navbar, no shop around them */}
      <Route
        path="/card/:token"
        element={
          <Suspense fallback={null}>
            <Fresh page={CardOpen} />
          </Suspense>
        }
      />
      <Route
        path="/gift/:token"
        element={
          <Suspense fallback={null}>
            <Fresh page={GiftRecipient} />
          </Suspense>
        }
      />

      {/* the admin dashboard (Laravel lets only admins in): its own layout with the side menu */}
      <Route
        path="/admin"
        element={
          <Suspense fallback={null}>
            <AdminLayout />
          </Suspense>
        }
      >
        <Route index element={<Dashboard />} />
        <Route path="orders" element={<AdminOrders />} />
        <Route path="insights" element={<Insights />} />
        <Route path="products" element={<AdminProducts />} />
        <Route path="baskets" element={<AdminBaskets />} />
        <Route path="ready-made" element={<ReadyMadeAdmin />} />
        <Route path="cards" element={<CardsAdmin />} />
        <Route path="categories" element={<Categories />} />
        <Route path="customers" element={<Customers />} />
        <Route path="subscribers" element={<Subscribers />} />
        <Route path="security" element={<Security />} />
      </Route>

      <Route path="*" element={<ServerPage />} />
    </Routes>
  );
}
