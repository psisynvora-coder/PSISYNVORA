import static com.kms.katalon.core.testobject.ObjectRepository.findTestObject
import com.kms.katalon.core.webui.keyword.WebUiBuiltInKeywords as WebUI
import com.kms.katalon.core.model.FailureHandling
import com.kms.katalon.core.configuration.RunConfiguration
import internal.GlobalVariable as GlobalVariable
import iec.Helper

WebUI.openBrowser('')
WebUI.maximizeWindow()
Helper.login('admin', 'admin01', 'Admin@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_Dashboard/tabel_8_Kategori'))
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/data-kelas')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_DataKelas/heading_Data_Kelas'))
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/waiting-list')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_WaitingList/select_kategori'))
WebUI.navigateToUrl(GlobalVariable.BASE_URL + '/admin/proses-saw')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Admin_SAW/select_Kelompok_Kelas'))
Helper.logout()

Helper.login('owner', 'owner01', 'Owner@123')
WebUI.verifyElementVisible(findTestObject('Object Repository/Page_Owner_Dashboard/tabel_Ringkasan_8_Kategori'))
WebUI.closeBrowser()
