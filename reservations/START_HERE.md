# Add the reservations folder on Windows

This folder contains the customer booking pages, the employee rental desk, and their PHP endpoints. It uses the team's existing login, styles and database connection. The only folder to copy is `reservations`.

## 1. Open your own copy of the team repository

For a fresh setup, start GitHub Desktop and choose **File → Clone repository**. Select the team's repository. Set **Local path** to an unused folder such as `C:\xampp\htdocs\rental-lab` and click **Clone**. The examples below use that name.

If you already have a clean clone under `htdocs`, use it and substitute its folder name in the addresses below. If your existing clone has unfinished work, you can leave it where it is and use the fresh clone.

## 2. Create your branch

In GitHub Desktop, check **Current repository** and choose the team's base branch under **Current branch** (usually `main`). If using an existing clean clone, click **Fetch origin**, then **Pull origin** if offered. Choose **Current branch → New branch**, enter `feature/reservations`, and click **Create branch**. Check that the top bar now shows `feature/reservations`.

## 3. Copy one folder

1. In Downloads, right-click the ZIP and choose **Extract All**.
2. Open the extracted package. Copy the **reservations** folder that contains `index.php`, `api`, `css`, and `js`.
3. In GitHub Desktop, choose **Repository → Show in Explorer**. You should see the team's `backend` and `frontend` folders there.
4. Paste **reservations** beside those folders. If Windows asks to merge or replace existing files, cancel the paste and check the destination.
5. In the example setup, the entry file is now `C:\xampp\htdocs\rental-lab\reservations\index.php`. In GitHub Desktop, the **Changes** tab should show 17 added files under `reservations/`.

## 4. Start the local site

Open the **XAMPP Control Panel** and start **Apache** and **MySQL**. Use your own local practice database for the booking tests. Making or cancelling a booking writes a row or changes its status in the database the site is connected to.

- **Already set up.** If your local practice database `car_rental_db` already has `users`, `vehicles`, and `reservations`, skip the import.
- **Fresh installation.** Open [local phpMyAdmin](http://localhost/phpmyadmin/). Choose **New**, create `car_rental_db`, and select it on the left. In that empty database, choose **Import → Choose File**, select the team's `car_rental_db.sql`, and click **Import** (or **Go**, depending on the version).

Open the [reservation site](http://localhost/rental-lab/reservations/) in your browser. The existing team navigation has its own entry points. Bookmark this address to return to your new pages. If Apache uses a custom port, include that port after `localhost`.

## 5. Try all six features

Use a pickup at least a few days in the future so you can test modifications and cancellation. Choose a car that appears in the search and record the booking ID shown after you reserve it.

| Step | Action | Expected result |
| --- | --- | --- |
| 1. Check availability | In **Find a car**, enter a future pick-up date and a later return date. Click **Search cars**. | Available cars appear with their daily rates. |
| 2. Make a reservation | Sign in as a test customer, select **Book car**, review the dates and price, and choose **Confirm booking**. New users can select **Sign in → Create an account in a new tab**, register and return to the booking tab to sign in. | **My bookings** opens with your booking ID and a **Pending** reservation. The same car is absent from an overlapping search. |
| 3. View customer history | Open **My bookings** and search for the booking ID. | Your own booking and its dates, status and estimated total appear. |
| 4. Modify | In that row, choose **Manage → Modify reservation**. Set new future dates, search again, choose a car and press **Save changes**. | The same booking ID shows the new details. |
| 5. Manage as an employee | In a separate private browser window, open the [employee rental desk](http://localhost/rental-lab/reservations/rental-desk.html) and sign in with a test Employee account. Find the ID and choose **Review request → Confirm request**. | The reservation becomes **Confirmed**. Refresh the customer's **My bookings** page to see the update. |
| 6. Cancel | In the customer window before pick-up, choose **Manage → Cancel reservation** and confirm. | The row stays in history as **Cancelled**. Searching the same dates offers the car again if no other booking holds it. |

For the employee test, use an employee test account your team already uses. If your private practice database is newly imported and you have no employee login, register a second test account. In that practice database only, open **phpMyAdmin → car_rental_db → users → Browse**, find your newly registered test email, choose **Edit**, set `role` to `Employee`, and save. Sign in with that test account's password in the private window.

**Return-day check.** If a car is booked for the 10th through the 13th of a future month, a search from the 12th through the 14th should exclude it. A search starting on the 13th can show it again if it has no other booking for those dates.

## 6. Submit for review

In GitHub Desktop, check that **Current branch** is `feature/reservations`. In **Changes**, select only the 17 new files under `reservations/`. Enter `Add customer and employee reservation features` as the summary, then click **Commit … to feature/reservations**. Choose **Publish branch** (or **Push origin** if the branch is already published). Choose **Preview Pull Request**, confirm the team's base branch, and choose **Create Pull Request**. Leave the pull request open for your team's review.

## References

- [GitHub Desktop · Cloning a repository](https://docs.github.com/en/desktop/adding-and-cloning-repositories/cloning-and-forking-repositories-from-github-desktop)
- [GitHub Desktop · Managing branches](https://docs.github.com/en/desktop/making-changes-in-a-branch/managing-branches-in-github-desktop)
- [GitHub Desktop · Creating a pull request](https://docs.github.com/en/pull-requests/how-tos/create-pull-requests/creating-a-pull-request?tool=desktop)
- [Apache Friends · XAMPP for Windows](https://www.apachefriends.org/faq_windows.html)
- [phpMyAdmin · Importing into a database](https://docs.phpmyadmin.net/en/latest/import_export.html)
