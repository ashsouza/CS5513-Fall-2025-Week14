import Link from 'next/link';
import Date from '../components/date';
// Import the Head component from Next.js to manage HTML document head.
import Head from 'next/head'; 
// Import the custom Layout component and a constant `siteTitle` for page structure and metadata.
import Layout, { siteTitle } from '../components/layout'; 
// Import a CSS module for utility styles.
import utilStyles from '../styles/utils.module.css'; 
// Import a function to get sorted post data from the local data source.
import { getSortedPostsData } from '../lib/posts-json';
// Import a function to get sorted post data from the local data source.
import { getSortedLargeParrotPostsData } from '../lib/largeparrots-json';
import Image from 'next/image'

export async function getStaticProps() {
  const allPostsData =  await getSortedPostsData();
  const allLargeParrotPostsData = await getSortedLargeParrotPostsData();
  return {
    props: {
      allPostsData,
      allLargeParrotPostsData
    },
    revalidate: 60
  };
}

function isValidImageUrl(url) {
  return (
    typeof url === 'string' &&
    (url.startsWith('http://') ||
      url.startsWith('https://') ||
      url.startsWith('/'))
  );
}

// Define a default export for the Home page component.
export default function Home({ allPostsData, allLargeParrotPostsData }) {
  // The function returns the JSX structure for the home page.
  return (
    // Wrap the page content in the Layout component, passing `home` as a prop.
    // to apply home-specific styling.
    <Layout home> 

      <Head>
        <title>Ashley's Page</title>
      </Head>
      <section className={utilStyles.headingMd}>
        <p>Hello, my name is Ashley. I am a student web developer with a love for birds.</p>
        <p>
          (This is a sample website - you’ll be building a site like this on{' '}
          <a href="https://nextjs.org/learn">our Next.js tutorial</a>.)
        </p>
      </section>

      <section className={`${utilStyles.headingMd} ${utilStyles.padding1px}`}>
        <h2 className={utilStyles.headingLg}>Blog</h2>
        <ul className={utilStyles.list}>
          {allPostsData.map(({ id, date, title }) => (
          <li className={utilStyles.listItem} key={id}>
            <Link href={`/posts/${id}`}>{title}</Link>
              <br />
              <small className={utilStyles.lightText}>
            <Date dateString={date} />
              </small>
          </li>
          ))}
        </ul>
      </section>

      <section className={`${utilStyles.headingMd} ${utilStyles.padding1px}`}>
        <h2 className={utilStyles.headingLg}>Large Parrot Posts</h2>
        <ul className={utilStyles.list}>
          {allLargeParrotPostsData.map(({ id, date, title, price, featured_image }) => (
          <li className={utilStyles.listItem} key={id}>
            <Link href={`/largeparrots/${id}`}>{title}</Link>
              <br />
              {isValidImageUrl(featured_image) && (
                <Image 
                  src={featured_image}
                  width={100}
                  height={50}
                  alt="Large Parrot Image"
                />
              )}
              {price && <small className={utilStyles.lightText}>Price: ${price}</small>}
              <br />
              <small className={utilStyles.lightText}>
            <Date dateString={date} />
              </small>
          </li>
          ))}
        </ul>
      </section>

    </Layout>
  );
}